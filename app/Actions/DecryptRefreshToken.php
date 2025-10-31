<?php

declare(strict_types=1);

namespace App\Actions;

use RuntimeException;

final class DecryptRefreshToken
{
    private string $key;

    public function __construct()
    {
        $this->key = $this->loadKey();
    }

    public function handle(string $ciphertext, string $nonce): string
    {
        $plain = sodium_crypto_secretbox_open($ciphertext, $nonce, $this->key);

        if ($plain === false) {
            throw new RuntimeException('Unable to decrypt refresh token.');
        }

        return $plain;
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
