
<?php

namespace YourVendor\LangEditor\Support;

use RuntimeException;

class ArrayFile
{
    public static function read(string $path): array
    {
        if (!is_file($path)) return [];
        try {
            $data = (static function ($__path) {
                return include $__path;
            })($path);
        } catch (\Throwable $e) {
            throw new RuntimeException("Invalid PHP lang file: {$path}. {$e->getMessage()}");
        }
        return is_array($data) ? $data : [];
    }

    public static function write(string $path, array $data): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        ksort($data);
        $export = var_export($data, true);
        $content = "<?php\n\nreturn {$export};\n";

        $tmp = $path.'.tmp';
        file_put_contents($tmp, $content, LOCK_EX);
        rename($tmp, $path);
    }
}
