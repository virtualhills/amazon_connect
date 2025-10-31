<?php

declare(strict_types=1);

namespace Tests\Unit\Actions;

use App\Actions\DecryptRefreshToken;
use App\Actions\EncryptRefreshToken;
use Tests\TestCase;

final class EncryptRefreshTokenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $key = base64_encode(str_repeat('k', SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        putenv('BROKER_MASTER_KEY_BASE64=' . $key);
        $_ENV['BROKER_MASTER_KEY_BASE64'] = $key;
        $_SERVER['BROKER_MASTER_KEY_BASE64'] = $key;
    }

    public function test_encrypt_and_decrypt_round_trip(): void
    {
        $encrypt = $this->app->make(EncryptRefreshToken::class);
        $decrypt = $this->app->make(DecryptRefreshToken::class);

        $token = 'refresh-token-value';
        $encrypted = $encrypt->handle($token);
        $decrypted = $decrypt->handle($encrypted->ciphertext, $encrypted->nonce);

        $this->assertSame($token, $decrypted);
        $this->assertNotSame($token, $encrypted->ciphertext);
    }
}
