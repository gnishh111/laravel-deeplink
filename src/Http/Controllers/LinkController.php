<?php

namespace CodeCraft\LaravelDeepLink\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use CodeCraft\LaravelDeepLink\Services\DeepLinkService;

class LinkController extends Controller
{
    /**
     * Create a custom deep link for sharing from the mobile app.
     */
    public function create(Request $request, DeepLinkService $deepLinks): JsonResponse
    {
        $validated = $request->validate([
            'target'   => 'required|string|max:255',
            'screen'   => 'nullable|string|max:200',
            'params'   => 'nullable|array',
            'params.*' => 'string|max:255',
            'campaign' => 'nullable|string|max:100',
            'source'   => 'nullable|string|max:100',
            'medium'   => 'nullable|string|max:100',
        ]);

        $userId = $request->user()?->id;
        $link = $deepLinks->createLink($validated, $userId ? (int) $userId : null);
        $params = $link->params ? json_decode($link->params, true) : [];

        return response()->json([
            'status'    => true,
            'code'      => $link->code,
            'url'       => $deepLinks->buildShortUrl($link->code),
            'deep_link' => $deepLinks->buildDeepLinkUri($link->target, $link->screen, is_array($params) ? $params : []),
        ]);
    }

    /**
     * Public short-link redirect (/l/{code}) with Android Intent + iOS/Desktop fallback.
     */
    public function redirect(string $code, Request $request, DeepLinkService $deepLinks): RedirectResponse|View
    {
        $table = $deepLinks->table();

        $link = DB::table($table)
            ->where('code', $code)
            ->where('status', 1)
            ->first();

        if (! $link) {
            abort(404);
        }

        DB::table($table)->where('id', $link->id)->increment('clicks');

        $params = $link->params ? json_decode($link->params, true) : [];
        if (! is_array($params)) {
            $params = [];
        }

        $targetPath = $deepLinks->buildTargetPath($link->target, $link->screen, $params);
        $scheme = (string) config('deeplink.scheme', 'myapp');
        $androidPackage = (string) config('deeplink.android_package', '');
        $iosAppStoreUrl = (string) config('deeplink.ios_app_store_url', '');
        $fallbackWebUrl = (string) config('deeplink.fallback_web_url', url('/'));

        $deepLink = $scheme . '://' . $targetPath;
        $referrer = rawurlencode('deep_link=' . rawurlencode($deepLink));
        $playStoreUrl = $androidPackage !== ''
            ? "https://play.google.com/store/apps/details?id={$androidPackage}&referrer={$referrer}"
            : $fallbackWebUrl;

        $userAgent = (string) $request->header('User-Agent', '');

        if (stripos($userAgent, 'Android') !== false && $androidPackage !== '') {
            return redirect()->away(
                'intent://' . $targetPath
                    . '#Intent;scheme=' . $scheme
                    . ';package=' . $androidPackage
                    . ';S.browser_fallback_url=' . rawurlencode($playStoreUrl)
                    . ';end'
            );
        }

        $isIos = preg_match('/iPhone|iPad|iPod/i', $userAgent) === 1;
        $fallback = $isIos
            ? ($iosAppStoreUrl !== '' ? $iosAppStoreUrl : $fallbackWebUrl)
            : $playStoreUrl;

        return view('deeplink::redirect', [
            'appName'      => (string) config('deeplink.app_name', config('app.name', 'App')),
            'primaryColor' => (string) config('deeplink.branding.primary_color', '#111827'),
            'accentColor'  => (string) config('deeplink.branding.accent_color', '#2563EB'),
            'logoUrl'      => (string) config('deeplink.branding.logo_url', ''),
            'deepLink'     => $deepLink,
            'fallback'     => $fallback,
            'playStoreUrl' => $playStoreUrl,
            'iosStoreUrl'  => $iosAppStoreUrl,
            'referralCode' => $params['referral_code'] ?? null,
            'isIos'        => $isIos,
        ]);
    }

    /**
     * Public JSON resolver for App Links / Universal Links.
     */
    public function resolve(string $code, DeepLinkService $deepLinks): JsonResponse
    {
        $table = $deepLinks->table();

        $link = DB::table($table)
            ->where('code', $code)
            ->where('status', 1)
            ->first();

        if (! $link) {
            return response()->json([
                'status'  => false,
                'message' => 'Deep link not found.',
            ], 404);
        }

        DB::table($table)->where('id', $link->id)->increment('clicks');

        $params = $link->params ? json_decode($link->params, true) : null;

        return response()->json([
            'status' => true,
            'target' => $link->target,
            'screen' => $link->screen,
            'params' => (is_array($params) && ! empty($params)) ? $params : null,
        ]);
    }

    /**
     * Serve Android Digital Asset Links for App Links verification.
     */
    public function assetLinks(): JsonResponse
    {
        $package = (string) config('deeplink.android_package', '');
        $sha256 = trim((string) config('deeplink.android_sha256', ''));

        $fingerprints = $sha256 !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $sha256))))
            : [];

        return response()->json([
            [
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target'   => [
                    'namespace'                => 'android_app',
                    'package_name'             => $package,
                    'sha256_cert_fingerprints' => $fingerprints,
                ],
            ],
        ]);
    }

    /**
     * Serve Apple App Site Association for iOS Universal Links verification.
     */
    public function appleAppSiteAssociation(): JsonResponse
    {
        $teamId = trim((string) config('deeplink.ios_team_id', ''));
        $bundleId = trim((string) config('deeplink.ios_bundle_id', ''));
        $appId = $teamId !== '' ? "{$teamId}.{$bundleId}" : $bundleId;

        $prefix = trim((string) config('deeplink.route_prefix', 'l'), '/');
        $pathPattern = $prefix !== '' ? "/{$prefix}/*" : '/*';

        return response()->json([
            'applinks' => [
                'apps'    => [],
                'details' => [
                    [
                        'appID' => $appId,
                        'paths' => [$pathPattern],
                    ],
                ],
            ],
        ]);
    }
}
