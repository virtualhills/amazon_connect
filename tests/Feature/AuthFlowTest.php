<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AuthSessionStatus;
use App\Jobs\DeliverAuthResultJob;
use App\Models\AuthSession;
use App\Models\BrokerApplication;
use App\Models\Tenant;
use App\Services\HmacSigner;
use App\Services\LwaClient;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class AuthFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'broker.state_cache_store' => 'array',
            'broker.allowed_return_url_regex' => '^https:\/\/app\\.example\\.com\/.*',
        ]);

        $key = base64_encode(str_repeat('l', SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        putenv('BROKER_MASTER_KEY_BASE64=' . $key);
        $_ENV['BROKER_MASTER_KEY_BASE64'] = $key;
        $_SERVER['BROKER_MASTER_KEY_BASE64'] = $key;
    }

    protected function tearDown(): void
    {
        \Mockery::close();

        parent::tearDown();
    }

    public function test_full_authorization_flow(): void
    {
        Queue::fake();

        $tenant = Tenant::factory()->create();
        $app = BrokerApplication::factory()->create([
            'tenant_id' => $tenant->id,
            'webhook_url' => 'https://erp.example.com/webhook',
            'allowed_return_url_pattern' => '^https:\/\/app\\.example\\.com\/.*',
            'init_hmac_secret' => 'init-secret',
            'webhook_hmac_secret' => 'webhook-secret',
        ]);

        $mock = \Mockery::mock(LwaClient::class);
        $mock->shouldReceive('generateCodeVerifier')->andReturn('code-verifier');
        $mock->shouldReceive('buildAuthorizationUrl')->andReturn('https://amazon.example/auth');
        $mock->shouldReceive('exchangeCodeForTokens')->andReturn([
            'refresh_token' => 'refresh-token',
            'selling_partner_id' => 'SELLER123',
            'marketplace_ids' => ['ATVPDKIKX0DER'],
        ]);

        $this->app->instance(LwaClient::class, $mock);

        $payload = [
            'tenant_id' => $tenant->id,
            'app_id' => $app->id,
            'return_url' => 'https://app.example.com/return',
        ];
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $nonce = 'nonce-value';

        $signer = new HmacSigner();
        $signature = $signer->makeSignature('init-secret', 'POST', '/v1/auth/init', $body, $timestamp);

        $response = $this->withHeaders([
            config('broker.hmac_header') => $signature,
            config('broker.timestamp_header') => $timestamp,
            config('broker.nonce_header') => $nonce,
        ])->postJson('/v1/auth/init', $payload);

        $response->assertOk();
        $sessionId = $response->json('session_id');
        $this->assertNotNull($sessionId);

        /** @var AuthSession $session */
        $session = AuthSession::query()->findOrFail($sessionId);
        $this->assertSame(AuthSessionStatus::INITIATED, $session->status);

        $state = $session->state;
        $this->assertNotNull($state);

        $callbackResponse = $this->get('/callback/amazon?state=' . urlencode((string) $state) . '&code=auth-code');
        $callbackResponse->assertOk();

        $session->refresh();
        $this->assertSame(AuthSessionStatus::AUTHORIZED, $session->status);
        $this->assertSame('SELLER123', $session->selling_partner_id);
        $this->assertSame('ATVPDKIKX0DER', $session->marketplace_id);

        Queue::assertPushed(DeliverAuthResultJob::class, static function (DeliverAuthResultJob $job) use ($session): bool {
            $reflection = new \ReflectionClass($job);
            $property = $reflection->getProperty('sessionId');
            $property->setAccessible(true);

            return $property->getValue($job) === $session->id;
        });
    }
}
