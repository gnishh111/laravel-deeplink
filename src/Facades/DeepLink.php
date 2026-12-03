<?php

namespace CodeCraft\LaravelDeepLink\Facades;

use Illuminate\Support\Facades\Facade;
use CodeCraft\LaravelDeepLink\Services\DeepLinkService;

/**
 * @method static string buildTargetPath(string $target, ?string $screen = null, array $params = [])
 * @method static string buildDeepLinkUri(string $target, ?string $screen = null, array $params = [])
 * @method static string buildShortUrl(string $code)
 * @method static object createLink(array $data, ?int $userId = null)
 * @method static array|null forReferral(int $userId, string $referralCode)
 * @method static array|null forUserReferral(object $user)
 * @method static string forAppOpen(?int $userId = null)
 *
 * @see \CodeCraft\LaravelDeepLink\Services\DeepLinkService
 */
class DeepLink extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DeepLinkService::class;
    }
}
