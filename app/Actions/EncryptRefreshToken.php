<?php

declare(strict_types=1);

namespace App\Actions;

use App\DataTransferObjects\EncryptedValue;
use RuntimeException;

final class EncryptRefreshToken
{
    private string $key;

    public function __construct()
    {
        $this->key = $this->loadKey();
    }

    public function handle(string $refreshToken): EncryptedValue
    {
        if ($refreshToken === '') {
            throw new RuntimeException('Refresh token cannot be empty.');
        }

        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($refreshToken, $nonce, $this->key);

        return new EncryptedValue($ciphertext, $nonce);
    }

    private function loadKey(): string
    {
        $key = base64_decode((string) env('BROKER_MASTER_KEY_BASE64'), true);

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('Invalid BROKER_MASTER_KEY_BASE64.');
        }

        return $key;
    }
}
