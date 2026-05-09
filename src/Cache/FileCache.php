<?php

declare(strict_types=1);

namespace LowestShipping\Cache;

class FileCache implements CacheInterface
{
    private readonly string $cacheDir;

    public function __construct(?string $cacheDir = null)
    {
        $this->cacheDir = $cacheDir ?? __DIR__ . '/../../var/cache';
        $this->ensureDirectoryExists();
    }

    public function get(string $key): ?string
    {
        $file = $this->getFilePath($key);

        if (!is_file($file) || !is_readable($file)) {
            return null;
        }

        $content = file_get_contents($file);
        if ($content === false) {
            return null;
        }

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['expires'], $data['value'])) {
            @unlink($file);
            return null;
        }

        if (time() >= (int) $data['expires']) {
            @unlink($file);
            return null;
        }

        return (string) $data['value'];
    }

    public function set(string $key, string $value, int $ttl): void
    {
        $file = $this->getFilePath($key);
        $data = [
            'expires' => time() + $ttl,
            'value' => $value,
        ];

        file_put_contents($file, json_encode($data, JSON_THROW_ON_ERROR), LOCK_EX);
    }

    private function getFilePath(string $key): string
    {
        return $this->cacheDir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.cache';
    }

    private function ensureDirectoryExists(): void
    {
        if (is_dir($this->cacheDir)) {
            return;
        }

        mkdir($this->cacheDir, 0777, true);
    }
}
