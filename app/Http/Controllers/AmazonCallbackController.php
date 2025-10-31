<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\EncryptRefreshToken;
use App\Enums\AuthSessionStatus;
use App\Jobs\DeliverAuthResultJob;
use App\Models\AuthEvent;
use App\Models\AuthSession;
use App\Models\BrokerApplication;
use App\Models\LwaCredential;
use App\Models\Seller;
use App\Services\LwaClient;
use App\Services\RedisStateStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class AmazonCallbackController extends Controller
{
    public function __construct(
        private readonly RedisStateStore $stateStore,
        private readonly LwaClient $lwaClient,
        private readonly EncryptRefreshToken $encryptRefreshToken
    ) {
    }

    public function handle(Request $request): View
    {
        $state = (string) $request->query('state', '');

        if ($state === '') {
            return $this->errorView('Missing state parameter.');
        }

        $statePayload = $this->stateStore->popState($state);

        if ($statePayload === null) {
            return $this->errorView('State has expired or is invalid.');
        }

        $session = AuthSession::query()->find($statePayload['session_id']);

        if ($session === null) {
            return $this->errorView('Authorization session not found.');
        }

        if ($request->has('error')) {
            $session->status = AuthSessionStatus::FAILED;
            $session->error_code = (string) $request->query('error');
            $session->error_message = (string) $request->query('error_description');
            $session->save();

            AuthEvent::create([
                'auth_session_id' => $session->id,
                'type' => 'auth_error',
                'payload_json' => [
                    'error' => $session->error_code,
                ],
            ]);

            return $this->errorView('Authorization failed.');
        }

        $code = (string) $request->query('code', '');

        if ($code === '') {
            return $this->errorView('Missing authorization code.');
        }

        $redirectUri = route('amazon.callback');
        $tokens = $this->lwaClient->exchangeCodeForTokens($code, $statePayload['code_verifier'], $redirectUri);

        $refreshToken = $tokens['refresh_token'] ?? null;

        if (! is_string($refreshToken) || $refreshToken === '') {
            Log::error('Refresh token missing from LWA response.', ['session' => $session->id]);

            $session->status = AuthSessionStatus::FAILED;
            $session->error_code = 'missing_refresh_token';
            $session->save();

            return $this->errorView('Unable to complete authorization.');
        }

        $encryption = $this->encryptRefreshToken->handle($refreshToken);

        /** @var BrokerApplication $app */
        $app = BrokerApplication::query()->findOrFail($session->app_id);

        $sellingPartnerId = Arr::get($tokens, 'selling_partner_id');
        $marketplaceIds = Arr::wrap(Arr::get($tokens, 'marketplace_ids'));

        $session->status = AuthSessionStatus::AUTHORIZED;
        $session->selling_partner_id = is_string($sellingPartnerId) ? $sellingPartnerId : null;
        $session->marketplace_id = is_array($marketplaceIds) && $marketplaceIds !== [] ? (string) $marketplaceIds[0] : null;
        $session->save();

        LwaCredential::query()->updateOrCreate(
            [
                'tenant_id' => $session->tenant_id,
                'app_id' => $session->app_id,
            ],
            [
                'refresh_token_enc' => $encryption->ciphertext,
                'refresh_token_nonce' => $encryption->nonce,
                'revoked_at' => null,
            ]
        );

        if ($session->selling_partner_id !== null) {
            Seller::query()->updateOrCreate(
                [
                    'tenant_id' => $session->tenant_id,
                    'app_id' => $session->app_id,
                    'selling_partner_id' => $session->selling_partner_id,
                ],
                [
                    'marketplace_ids' => is_array($marketplaceIds) ? $marketplaceIds : [],
                ]
            );
        }

        AuthEvent::create([
            'auth_session_id' => $session->id,
            'type' => 'tokens_saved',
            'payload_json' => [
                'selling_partner_id' => $session->selling_partner_id,
                'marketplace_ids' => $marketplaceIds,
            ],
        ]);

        DeliverAuthResultJob::dispatch($session->id);

        return view('auth.callback-success', [
            'returnUrl' => $statePayload['return_url'] ?? null,
        ]);
    }

    private function errorView(string $message): View
    {
        return view('auth.callback-error', [
            'message' => $message,
        ])->setStatusCode(Response::HTTP_BAD_REQUEST);
    }
}
