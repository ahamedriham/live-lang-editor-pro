
<?php

namespace YourVendor\LangEditor\Support;

use RuntimeException;

class JsonFile
{
    public static function read(string $path): array
    {
        if (!is_file($path)) return [];
        $json = file_get_contents($path);
        $data = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException("Invalid JSON lang file: {$path}: ".json_last_error_msg());
        }
        return $data ?: [];
    }

    public static function write(string $path, array $data): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        ksort($data);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
        $tmp = $path.'.tmp';
        file_put_contents($tmp, $json, LOCK_EX);
        rename($tmp, $path);
    }
}
