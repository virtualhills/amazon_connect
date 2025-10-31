<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Base64Url;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use RuntimeException;

final class LwaClient
{
    private ClientInterface $client;

    private string $authUrl;

    private string $tokenUrl;

    private string $clientId;

    private string $clientSecret;

    /** @var string[] */
    private array $scopes;

    public function __construct(?ClientInterface $client = null)
    {
        $this->client = $client ?? new Client();
        $this->authUrl = (string) env('LWA_AUTH_URL', 'https://www.amazon.com/ap/oa');
        $this->tokenUrl = (string) env('LWA_TOKEN_URL', 'https://api.amazon.com/auth/o2/token');
        $this->clientId = (string) env('LWA_CLIENT_ID');
        $this->clientSecret = (string) env('LWA_CLIENT_SECRET');
        $scopes = (string) env('LWA_SCOPES', 'sellingpartnerapi::migration');
        $this->scopes = array_values(array_filter(array_map('trim', explode(' ', $scopes))));

        if ($this->clientId === '' || $this->clientSecret === '') {
            throw new RuntimeException('Missing LWA client configuration.');
        }
    }

    public function generateCodeVerifier(): string
    {
        return Base64Url::encode(random_bytes(32));
    }

    public function buildAuthorizationUrl(string $state, string $codeVerifier, string $redirectUri): string
    {
        $query = http_build_query([
            'client_id' => $this->clientId,
            'scope' => implode(' ', $this->scopes),
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'code_challenge' => $this->generateCodeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
        ]);

        return $this->authUrl . '?' . $query;
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeCodeForTokens(string $code, string $codeVerifier, string $redirectUri): array
    {
        try {
            $response = $this->client->request('POST', $this->tokenUrl, [
                RequestOptions::FORM_PARAMS => [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $redirectUri,
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'code_verifier' => $codeVerifier,
                ],
            ]);
        } catch (GuzzleException $exception) {
            throw new RuntimeException('Failed to exchange authorization code: ' . $exception->getMessage(), 0, $exception);
        }

        $body = (string) $response->getBody();
        /** @var array<string, mixed> $payload */
        $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        return $payload;
    }

    private function generateCodeChallenge(string $codeVerifier): string
    {
        return Base64Url::encode(hash('sha256', $codeVerifier, true));
    }
}
