<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AuthSessionStatus;
use App\Models\AuthEvent;
use App\Models\AuthSession;
use App\Models\BrokerApplication;
use App\Models\Tenant;
use App\Services\HmacSigner;
use App\Services\LwaClient;
use App\Services\RedisStateStore;
use App\Support\Base64Url;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AuthInitController extends Controller
{
    public function __construct(
        private readonly HmacSigner $signer,
        private readonly RedisStateStore $stateStore,
        private readonly LwaClient $lwaClient
    ) {
    }

    public function init(Request $request): JsonResponse
    {
        $headers = $this->extractHeaders($request);
        $this->validateTimestamp($headers['timestamp']);
        $this->guardNonce($headers['nonce']);

        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'app_id' => ['required', 'integer'],
            'return_url' => ['required', 'url'],
            'context' => ['nullable', 'array'],
        ]);

        $tenant = Tenant::query()
            ->whereKey($validated['tenant_id'])
            ->where('active', true)
            ->firstOrFail();

        $app = BrokerApplication::query()
            ->where('tenant_id', $tenant->id)
            ->whereKey($validated['app_id'])
            ->firstOrFail();

        $body = $request->getContent();
        $path = '/' . ltrim($request->path(), '/');

        if (! $this->signer->verify(
            $app->init_hmac_secret,
            $request->method(),
            $path,
            $body,
            $headers['timestamp'],
            $headers['signature']
        )) {
            Log::warning('Invalid HMAC signature rejected.', [
                'app_id' => $app->id,
                'tenant_id' => $tenant->id,
            ]);

            abort(Response::HTTP_UNAUTHORIZED, 'Invalid signature.');
        }

        $this->assertReturnUrl($validated['return_url'], $app);

        $session = AuthSession::create([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'app_id' => $app->id,
            'return_url' => $validated['return_url'],
            'status' => AuthSessionStatus::INITIATED,
        ]);

        $state = Base64Url::encode(random_bytes(24));
        $codeVerifier = $this->lwaClient->generateCodeVerifier();

        $session->state = $state;
        $session->code_verifier = $codeVerifier;
        $session->save();

        $this->stateStore->storeState($state, [
            'session_id' => $session->id,
            'tenant_id' => $tenant->id,
            'app_id' => $app->id,
            'code_verifier' => $codeVerifier,
            'return_url' => $validated['return_url'],
        ]);

        AuthEvent::create([
            'auth_session_id' => $session->id,
            'type' => 'auth_init',
            'payload_json' => [
                'tenant_id' => $tenant->id,
                'app_id' => $app->id,
            ],
        ]);

        $redirectUri = route('amazon.callback');
        $authorizationUrl = $this->lwaClient->buildAuthorizationUrl($state, $codeVerifier, $redirectUri);

        return response()->json([
            'session_id' => $session->id,
            'authorization_url' => $authorizationUrl,
        ]);
    }

    /**
     * @return array{signature: string, timestamp: string, nonce: string}
     */
    private function extractHeaders(Request $request): array
    {
        $signatureHeader = $request->header(config('broker.hmac_header'));
        $timestampHeader = $request->header(config('broker.timestamp_header'));
        $nonceHeader = $request->header(config('broker.nonce_header'));

        if ($signatureHeader === null || $timestampHeader === null || $nonceHeader === null) {
            abort(Response::HTTP_BAD_REQUEST, 'Missing authentication headers.');
        }

        return [
            'signature' => $signatureHeader,
            'timestamp' => $timestampHeader,
            'nonce' => $nonceHeader,
        ];
    }

    private function validateTimestamp(string $timestamp): void
    {
        if (! ctype_digit($timestamp)) {
            abort(Response::HTTP_UNAUTHORIZED, 'Invalid timestamp.');
        }

        $ts = (int) $timestamp;
        $now = Carbon::now()->getTimestamp();

        if (abs($now - $ts) > 300) {
            abort(Response::HTTP_UNAUTHORIZED, 'Stale request.');
        }
    }

    private function guardNonce(string $nonce): void
    {
        if (! $this->stateStore->rememberNonce($nonce)) {
            abort(Response::HTTP_CONFLICT, 'Nonce already used.');
        }
    }

    private function assertReturnUrl(string $returnUrl, BrokerApplication $app): void
    {
        $globalPattern = config('broker.allowed_return_url_regex');

        if ($globalPattern !== null && preg_match('#' . $globalPattern . '#', $returnUrl) !== 1) {
            abort(Response::HTTP_BAD_REQUEST, 'Return URL not permitted.');
        }

        if ($app->allowed_return_url_pattern !== null && $app->allowed_return_url_pattern !== '') {
            if (preg_match('#' . $app->allowed_return_url_pattern . '#', $returnUrl) !== 1) {
                abort(Response::HTTP_BAD_REQUEST, 'Return URL rejected by application policy.');
            }
        }
    }
}
