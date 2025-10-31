<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Cache\Repository;

final class RedisStateStore
{
    public function __construct(
        private readonly Repository $cache,
        private readonly int $stateTtl,
        private readonly int $nonceTtl
    ) {
    }

    public function storeState(string $state, array $payload): void
    {
        $this->cache->put($this->stateKey($state), $payload, $this->stateTtl);
    }

    public function popState(string $state): ?array
    {
        /** @var array|null $payload */
        $payload = $this->cache->pull($this->stateKey($state));

        return $payload;
    }

    public function rememberNonce(string $nonce): bool
    {
        return $this->cache->add($this->nonceKey($nonce), true, $this->nonceTtl);
    }

    private function stateKey(string $state): string
    {
        return 'broker:state:' . $state;
    }

    private function nonceKey(string $nonce): string
    {
        return 'broker:nonce:' . $nonce;
    }
}
