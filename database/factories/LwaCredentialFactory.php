<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BrokerApplication;
use App\Models\LwaCredential;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LwaCredential>
 */
class LwaCredentialFactory extends Factory
{
    protected $model = LwaCredential::class;

    public function definition(): array
    {
        $ciphertext = random_bytes(64);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return [
            'tenant_id' => Tenant::factory(),
            'app_id' => BrokerApplication::factory(),
            'refresh_token_enc' => $ciphertext,
            'refresh_token_nonce' => $nonce,
            'revoked_at' => null,
        ];
    }
}
