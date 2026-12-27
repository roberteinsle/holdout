<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisitorAddressTest extends TestCase
{
    /** @return array<string, array{array<string, string>, string}> */
    public static function requests(): array
    {
        return [
            'through Cloudflare' => [['X-Forwarded-For' => '162.158.1.2', 'CF-Connecting-IP' => '203.0.113.7'], '203.0.113.7'],
            'through Cloudflare, IPv6' => [['X-Forwarded-For' => '2a06:98c0::1', 'CF-Connecting-IP' => '2001:db8::7'], '2001:db8::7'],
            'through Cloudflare, chain kept by the reverse proxy' => [['X-Forwarded-For' => '203.0.113.7, 162.158.1.2', 'CF-Connecting-IP' => '203.0.113.7'], '203.0.113.7'],
            'through Cloudflare, with a made-up chain' => [['X-Forwarded-For' => '192.0.2.1, 203.0.113.7, 162.158.1.2', 'CF-Connecting-IP' => '203.0.113.7'], '203.0.113.7'],
            'directly, with a made-up header' => [['X-Forwarded-For' => '198.51.100.9', 'CF-Connecting-IP' => '203.0.113.7'], '198.51.100.9'],
            'through Cloudflare, nonsense in the header' => [['X-Forwarded-For' => '162.158.1.2', 'CF-Connecting-IP' => 'nonsense'], '162.158.1.2'],
            'directly, with a made-up chain' => [['X-Forwarded-For' => '192.0.2.1, 198.51.100.9'], '198.51.100.9'],
            'without Cloudflare' => [['X-Forwarded-For' => '198.51.100.9'], '198.51.100.9'],
        ];
    }

    /** @param array<string, string> $headers */
    #[DataProvider('requests')]
    public function test_the_app_sees_the_visitors_address(array $headers, string $expected): void
    {
        Route::get('/test-ip', fn (Request $request): string => (string) $request->ip());

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.5'])->get('/test-ip', $headers)->assertOk()->assertContent($expected);
    }

    public function test_only_the_scheme_comes_from_the_reverse_proxy(): void
    {
        Route::get('/test-url', fn (): string => url('/login'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.5'])
            ->get('http://holdout.test/test-url', [
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'other.example',
                'X-Forwarded-Port' => '8443',
                'X-Forwarded-Prefix' => '/other',
            ])
            ->assertOk()
            ->assertContent('https://holdout.test/login');
    }
}
