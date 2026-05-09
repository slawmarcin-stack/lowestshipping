<?php

declare(strict_types=1);

namespace LowestShipping\Cache;

interface CacheInterface
{
    public function get(string $key): ?string;

    public function set(string $key, string $value, int $ttl): void;
}
