<?php

declare(strict_types=1);

namespace LowestShipping\Tests\Unit;

use LowestShipping\Cache\FileCache;
use PHPUnit\Framework\TestCase;

final class FileCacheTest extends TestCase
{
    private string $cacheDir;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/lowestshipping_cache_' . uniqid('', true);
    }

    protected function tearDown(): void
    {
        $files = glob($this->cacheDir . '/*');

        if (is_array($files)) {
            foreach ($files as $file) {
                @unlink($file);
            }
        }

        @rmdir($this->cacheDir);
    }

    public function testSetAndGetReturnSavedValue(): void
    {
        $cache = new FileCache($this->cacheDir);
        $cache->set('shipping_key', '12.34', 3600);

        $this->assertSame('12.34', $cache->get('shipping_key'));
    }

    public function testGetReturnsNullForExpiredCacheFile(): void
    {
        $cache = new FileCache($this->cacheDir);
        $file = $this->cacheDir . DIRECTORY_SEPARATOR . hash('sha256', 'expired_key') . '.cache';
        file_put_contents($file, json_encode(['expires' => time() - 10, 'value' => '12.34'], JSON_THROW_ON_ERROR), LOCK_EX);

        $this->assertNull($cache->get('expired_key'));
        $this->assertFileDoesNotExist($file);
    }

    public function testGetReturnsNullForInvalidCacheFile(): void
    {
        $cache = new FileCache($this->cacheDir);
        $file = $this->cacheDir . DIRECTORY_SEPARATOR . hash('sha256', 'broken_key') . '.cache';
        file_put_contents($file, 'not-valid-json', LOCK_EX);

        $this->assertNull($cache->get('broken_key'));
        $this->assertFileDoesNotExist($file);
    }
}
