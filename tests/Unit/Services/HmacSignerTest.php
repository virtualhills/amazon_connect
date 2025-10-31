<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\HmacSigner;
use PHPUnit\Framework\TestCase;

final class HmacSignerTest extends TestCase
{
    public function test_make_signature_matches_expected_value(): void
    {
        $signer = new HmacSigner();
        $secret = 'secret-key';
        $method = 'POST';
        $path = '/v1/auth/init';
        $body = json_encode(['foo' => 'bar'], JSON_THROW_ON_ERROR);
        $timestamp = '1700000000';

        $signature = $signer->makeSignature($secret, $method, $path, $body, $timestamp);

        self::assertSame('aa7b82772571ae4e0a267fd4224415deffce59b812a10fbd643930b133513884', $signature);
    }

    public function test_verify_signature(): void
    {
        $signer = new HmacSigner();
        $secret = 'another-secret';
        $method = 'POST';
        $path = '/resource';
        $body = 'payload';
        $timestamp = '1700000000';

        $signature = hash_hmac('sha256', $signer->canonicalString($method, $path, $body, $timestamp), $secret);

        self::assertTrue($signer->verify($secret, $method, $path, $body, $timestamp, $signature));
        self::assertFalse($signer->verify($secret, $method, $path, $body, $timestamp, 'invalid-signature'));
    }
}
