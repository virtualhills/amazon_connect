<?php

declare(strict_types=1);

namespace App\Services;

final class HmacSigner
{
    public function makeSignature(
        string $secret,
        string $method,
        string $path,
        string $body,
        string $timestamp
    ): string {
        $canonical = $this->canonicalString($method, $path, $body, $timestamp);

        return hash_hmac('sha256', $canonical, $secret);
    }

    public function verify(
        string $secret,
        string $method,
        string $path,
        string $body,
        string $timestamp,
        string $signature
    ): bool {
        $expected = $this->makeSignature($secret, $method, $path, $body, $timestamp);

        return hash_equals($expected, $signature);
    }

    public function canonicalString(string $method, string $path, string $body, string $timestamp): string
    {
        $hash = hash('sha256', $body);

        return strtoupper($method) . "\n" . $path . "\n" . $hash . "\n" . $timestamp;
    }
}
