<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\LwaClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

final class LwaClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        putenv('LWA_CLIENT_ID=test-client');
        putenv('LWA_CLIENT_SECRET=test-secret');
        putenv('LWA_AUTH_URL=https://example.com/authorize');
        putenv('LWA_TOKEN_URL=https://example.com/token');
        putenv('LWA_SCOPES=scope1 scope2');

        $_ENV['LWA_CLIENT_ID'] = 'test-client';
        $_ENV['LWA_CLIENT_SECRET'] = 'test-secret';
        $_ENV['LWA_AUTH_URL'] = 'https://example.com/authorize';
        $_ENV['LWA_TOKEN_URL'] = 'https://example.com/token';
        $_ENV['LWA_SCOPES'] = 'scope1 scope2';
    }

    public function test_generate_code_verifier_creates_base64url_string(): void
    {
        $client = new LwaClient(new Client());
        $verifier = $client->generateCodeVerifier();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-_]+$/', $verifier);
    }

    public function test_build_authorization_url_contains_expected_parameters(): void
    {
        $client = new LwaClient(new Client());
        $url = $client->buildAuthorizationUrl('state-value', 'code-verifier', 'https://app.test/callback');

        $this->assertStringContainsString('state=state-value', $url);
        $this->assertStringContainsString('code_challenge_method=S256', $url);
        $this->assertStringContainsString('scope=scope1+scope2', $url);
    }

    public function test_exchange_code_for_tokens_returns_payload(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['refresh_token' => 'rt', 'selling_partner_id' => 'spid'], JSON_THROW_ON_ERROR)),
        ]);
        $client = new LwaClient(new Client(['handler' => HandlerStack::create($mock)]));

        $result = $client->exchangeCodeForTokens('code', 'verifier', 'https://app.test/callback');

        $this->assertSame('rt', $result['refresh_token']);
        $this->assertSame('spid', $result['selling_partner_id']);
    }
}
