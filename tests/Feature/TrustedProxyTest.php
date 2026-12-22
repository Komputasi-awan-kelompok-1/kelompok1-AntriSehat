<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/scheme', fn () => response()->json([
            'secure' => request()->isSecure(),
            'asset' => asset('build/app.css'),
        ]));
    }

    public function test_forwarded_https_from_proxy_produces_https_asset_urls(): void
    {
        $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->getJson('/_test/scheme')
            ->assertOk()
            ->assertJsonPath('secure', true)
            ->assertJsonPath('asset', fn (string $url) => str_starts_with($url, 'https://'));
    }

    public function test_plain_http_request_stays_http(): void
    {
        $this->getJson('/_test/scheme')
            ->assertOk()
            ->assertJsonPath('secure', false);
    }
}
