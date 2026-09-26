<?php

namespace Tests\Feature;

use App\Services\Siak\SiakApiClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SiakApiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.siak', [
            'url' => 'https://siak.test',
            'username' => 'sync-user',
            'password' => 'sync-password',
            'login_path' => '/login',
            'timeout' => 15,
            'token_cache_key' => 'test.siak.access_token',
        ]);

        Cache::forget('test.siak.access_token');
    }

    public function test_it_logs_in_caches_the_token_and_sends_it_for_master_data_requests(): void
    {
        Http::fake([
            'https://siak.test/login' => Http::response(['status' => 'success', 'token' => 'cached-token']),
            'https://siak.test/master/fakultas*' => Http::response(['data' => [['kode' => 'FIKOM']]]),
        ]);

        $client = app(SiakApiClient::class);

        $this->assertSame(['data' => [['kode' => 'FIKOM']]], $client->get('/master/fakultas'));
        $this->assertSame('cached-token', $client->token());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://siak.test/login'
                && $request['username'] === 'sync-user'
                && $request['password'] === 'sync-password';
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://siak.test/master/fakultas'
                && $request->hasHeader('Authorization', 'Bearer cached-token');
        });
    }

    public function test_it_refreshes_the_token_once_when_the_master_data_request_is_unauthorized(): void
    {
        Cache::put('test.siak.access_token', 'expired-token', now()->addMinutes(5));

        Http::fakeSequence()
            ->pushStatus(401)
            ->push(['status' => 'success', 'token' => 'fresh-token'])
            ->push(['data' => []]);

        $this->assertSame(['data' => []], app(SiakApiClient::class)->get('/master/prodi'));

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://siak.test/login');
    }
}
