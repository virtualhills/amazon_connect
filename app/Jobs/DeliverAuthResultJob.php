<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AuthSessionStatus;
use App\Models\AuthEvent;
use App\Models\AuthSession;
use App\Services\HmacSigner;
use App\Support\Base64Url;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class DeliverAuthResultJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries;

    /** @var array<int, int> */
    private array $backoffSchedule;

    private string $sessionId;

    public function __construct(string $sessionId)
    {
        $this->sessionId = $sessionId;
        $this->tries = (int) config('broker.webhook_max_attempts', 5);
        $this->backoffSchedule = array_map('intval', config('broker.webhook_backoff', []));
    }

    public function backoff(): array
    {
        return $this->backoffSchedule;
    }

    public function handle(HmacSigner $signer): void
    {
        $session = AuthSession::with('app')->findOrFail($this->sessionId);
        $app = $session->app;

        if ($app === null) {
            throw new RuntimeException('Auth session missing application context.');
        }

        $session->status = AuthSessionStatus::WEBHOOK_PENDING;
        $session->save();

        $payload = [
            'session_id' => $session->id,
            'tenant_id' => $session->tenant_id,
            'app_id' => $session->app_id,
            'status' => $session->status->value,
            'selling_partner_id' => $session->selling_partner_id,
            'marketplace_id' => $session->marketplace_id,
            'return_url' => $session->return_url,
            'timestamp' => Carbon::now()->toIso8601String(),
        ];

        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = Carbon::now()->toIso8601String();
        $nonce = Base64Url::encode(random_bytes(18));
        $urlPath = $this->buildPath($app->webhook_url);

        $signature = $signer->makeSignature(
            $app->webhook_hmac_secret,
            'POST',
            $urlPath,
            $body,
            $timestamp
        );

        $client = $this->httpClient();

        try {
            $client->request('POST', $app->webhook_url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    config('broker.hmac_header') => $signature,
                    config('broker.timestamp_header') => $timestamp,
                    config('broker.nonce_header') => $nonce,
                ],
                'body' => $body,
            ]);
        } catch (GuzzleException $exception) {
            Log::warning('Webhook delivery failed', [
                'session' => $session->id,
                'attempts' => $this->attempts(),
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Unexpected error delivering webhook', [
                'session' => $session->id,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $session->status = AuthSessionStatus::DELIVERED;
        $session->save();

        AuthEvent::create([
            'auth_session_id' => $session->id,
            'type' => 'webhook_delivered',
            'payload_json' => [
                'status' => $session->status->value,
            ],
        ]);
    }

    private function httpClient(): ClientInterface
    {
        return new Client();
    }

    private function buildPath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);

        if ($query !== null) {
            $path .= '?' . $query;
        }

        return $path;
    }
}
