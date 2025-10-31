<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

final class EncryptedValue
{
    public function __construct(
        public readonly string $ciphertext,
        public readonly string $nonce
    ) {
    }
}
