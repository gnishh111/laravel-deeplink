<?php

namespace Prognostic\LaravelDeepLink\Tests;

use Illuminate\Foundation\Auth\User;
use Prognostic\LaravelDeepLink\Services\DeepLinkService;

class DeepLinkTest extends TestCase
{
    public function test_it_creates_and_resolves_a_deep_link(): void
    {
        $user = new User();
        $user->id = 42;

        $this->actingAs($user);

        $createResponse = $this->postJson('/api/v1/deep-links/create', [
            'target' => 'product',
            'screen' => 'detail',
            'params' => ['id' => '99'],
        ]);

        $createResponse->assertOk()->assertJson([
            'status'    => true,
            'deep_link' => 'demoapp://product/detail?id=99',
        ]);

        $code = $createResponse->json('code');

        $resolveResponse = $this->getJson("/api/v1/deep-links/resolve/{$code}");
        $resolveResponse->assertOk()->assertJson([
            'status' => true,
            'target' => 'product',
            'screen' => 'detail',
            'params' => ['id' => '99'],
        ]);
    }

    public function test_it_reuses_referral_and_app_open_links(): void
    {
        $service = app(DeepLinkService::class);

        $first = $service->forReferral(7, 'REF777');
        $second = $service->forReferral(7, 'REF777');

        $this->assertNotNull($first);
        $this->assertSame($first['code'], $second['code']);
        $this->assertStringContainsString('REF777', $first['share_message']);

        $open1 = $service->forAppOpen(7);
        $open2 = $service->forAppOpen(7);
        $this->assertSame($open1, $open2);
    }

    public function test_it_serves_assetlinks_and_aasa(): void
    {
        $this->getJson('/.well-known/assetlinks.json')
            ->assertOk()
            ->assertJsonPath('0.target.package_name', 'com.example.demo')
            ->assertJsonPath('0.target.sha256_cert_fingerprints.0', 'AA:BB:CC');

        $this->getJson('/.well-known/apple-app-site-association')
            ->assertOk()
            ->assertJsonPath('applinks.details.0.appID', 'TEAM123.com.example.demo')
            ->assertJsonPath('applinks.details.0.paths.0', '/l/*');
    }
}
