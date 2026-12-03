<?php

namespace Prognostic\LaravelDeepLink\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DeepLinkService
{
    public function table(): string
    {
        return (string) config('deeplink.table', 'deep_links');
    }

    public function buildTargetPath(string $target, ?string $screen = null, array $params = []): string
    {
        $path = ltrim(trim($target), '/');

        if ($screen !== null && trim($screen) !== '') {
            $path .= '/' . ltrim(trim($screen), '/');
        }

        if (! empty($params)) {
            $path .= '?' . http_build_query($params);
        }

        return $path;
    }

    public function buildDeepLinkUri(string $target, ?string $screen = null, array $params = []): string
    {
        $scheme = (string) config('deeplink.scheme', 'myapp');

        return $scheme . '://' . $this->buildTargetPath($target, $screen, $params);
    }

    public function buildShortUrl(string $code): string
    {
        $prefix = trim((string) config('deeplink.route_prefix', 'l'), '/');
        $path = $prefix !== '' ? "/{$prefix}/{$code}" : "/{$code}";

        return url($path);
    }

    public function createLink(array $data, ?int $userId = null): object
    {
        $table = $this->table();
        $length = max(4, (int) config('deeplink.code_length', 6));

        do {
            $code = Str::random($length);
        } while (DB::table($table)->where('code', $code)->exists());

        $params = $data['params'] ?? [];
        $now = now();
        $fullUrl = $this->buildShortUrl($code);

        $id = DB::table($table)->insertGetId([
            'code'       => $code,
            'created_by' => $userId,
            'target'     => ltrim(trim((string) $data['target']), '/'),
            'screen'     => isset($data['screen']) && trim((string) $data['screen']) !== ''
                ? trim((string) $data['screen'])
                : null,
            'full_url'   => $fullUrl,
            'params'     => ! empty($params) ? json_encode($params) : null,
            'campaign'   => $data['campaign'] ?? null,
            'source'     => $data['source'] ?? null,
            'medium'     => $data['medium'] ?? null,
            'clicks'     => 0,
            'status'     => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return DB::table($table)->where('id', $id)->first();
    }

    /**
     * Get or create a persistent referral share link using primitive user ID and referral code.
     *
     * @return array{code: string, url: string, deep_link: string, share_message: string}|null
     */
    public function forReferral(int $userId, string $referralCode): ?array
    {
        $referralCode = trim($referralCode);
        if ($referralCode === '') {
            return null;
        }

        $table = $this->table();

        $existing = DB::table($table)
            ->where('created_by', $userId)
            ->where('target', 'register')
            ->where('status', 1)
            ->orderBy('id')
            ->first();

        if (! $existing) {
            $existing = $this->createLink([
                'target'   => 'register',
                'params'   => ['referral_code' => $referralCode],
                'campaign' => 'referral',
                'source'   => 'app',
                'medium'   => 'share',
            ], $userId);
        }

        $params = $existing->params ? json_decode($existing->params, true) : ['referral_code' => $referralCode];
        $shortUrl = $this->buildShortUrl($existing->code);
        $deepLink = $this->buildDeepLinkUri($existing->target, $existing->screen, is_array($params) ? $params : []);

        $appName = (string) config('deeplink.app_name', config('app.name', 'App'));
        $template = (string) config(
            'deeplink.share_message_template',
            'Join :app using my referral link: :url (Referral Code: :code)'
        );

        $shareMessage = strtr($template, [
            ':app'  => $appName,
            ':url'  => $shortUrl,
            ':code' => $referralCode,
        ]);

        return [
            'code'          => $existing->code,
            'url'           => $shortUrl,
            'deep_link'     => $deepLink,
            'share_message' => $shareMessage,
        ];
    }

    /**
     * Convenience wrapper for user objects exposing `id` and `referral_code`.
     *
     * @return array{code: string, url: string, deep_link: string, share_message: string}|null
     */
    public function forUserReferral(object $user): ?array
    {
        return $this->forReferral(
            (int) ($user->id ?? 0),
            (string) ($user->referral_code ?? '')
        );
    }

    /**
     * Get or create a deep link that opens the app (or falls back to the Store).
     */
    public function forAppOpen(?int $userId = null): string
    {
        $androidPackage = (string) config('deeplink.android_package', '');
        $fallbackWebUrl = (string) config('deeplink.fallback_web_url', url('/'));
        $fallbackStore = $androidPackage !== ''
            ? "https://play.google.com/store/apps/details?id={$androidPackage}"
            : $fallbackWebUrl;

        $table = $this->table();

        if (! Schema::hasTable($table)) {
            return $fallbackStore;
        }

        $query = DB::table($table)
            ->where('target', 'open')
            ->where('status', 1);

        if ($userId !== null) {
            $query->where('created_by', $userId);
        } else {
            $query->whereNull('created_by');
        }

        $existing = $query->orderBy('id')->first();

        if (! $existing) {
            $existing = $this->createLink([
                'target'   => 'open',
                'campaign' => 'whatsapp_onboarding',
                'source'   => 'whatsapp',
                'medium'   => 'welcome',
            ], $userId);
        }

        return $this->buildShortUrl($existing->code);
    }
}
