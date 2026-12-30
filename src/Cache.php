<?php
declare(strict_types=1);

final class Cache
{
    private static string $dir = '';

    public static function init(string $dir): void
    {
        self::$dir = $dir;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    public static function get(string $key): ?string
    {
        $file = self::path($key);
        if (!is_file($file)) return null;
        $raw = file_get_contents($file);
        if ($raw === false) return null;
        $payload = json_decode($raw, true);
        if (!is_array($payload)) return null;
        if (($payload['expires'] ?? 0) < time()) {
            @unlink($file);
            return null;
        }
        return (string)($payload['html'] ?? '');
    }

    public static function put(string $key, string $html, int $ttl = 300): void
    {
        $file = self::path($key);
        $payload = json_encode(['expires' => time() + $ttl, 'html' => $html]);
        file_put_contents($file, $payload, LOCK_EX);
    }

    /** Cache JSON-serialisable data (never per-session HTML such as CSRF tokens). */
    public static function remember(string $key, callable $callback, int $ttl = 300): mixed
    {
        $cached = self::get($key);
        if ($cached !== null) {
            $decoded = json_decode($cached, true);
            if (is_array($decoded) && array_key_exists('data', $decoded)) return $decoded['data'];
        }
        $data = $callback();
        self::put($key, json_encode(['data' => $data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $ttl);
        return $data;
    }

    public static function forgetPrefix(string $prefix = ''): void
    {
        if (!is_dir(self::$dir)) return;
        foreach (glob(self::$dir . '/*.cache') ?: [] as $file) {
            if ($prefix === '' || str_contains(basename($file), $prefix)) {
                @unlink($file);
            }
        }
    }

    public static function flush(): void
    {
        self::forgetPrefix('');
    }

    private static function path(string $key): string
    {
        return rtrim(self::$dir, '/') . '/' . sha1($key) . '.cache';
    }
}
