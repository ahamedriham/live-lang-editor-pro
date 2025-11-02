
<?php

namespace YourVendor\LangEditor\Services;

use ZipArchive;

class Exporter
{
    public function __construct(protected array $config = [])
    {
        $this->config = $this->config ?: config('lang-editor');
    }

    public function zipName(string $suffix = 'export'): string
    {
        return 'lang-'.$suffix.'-'.date('Ymd_His').'.zip';
    }

    public function buildZipFromPairs(array $pairs): string
    {
        $tmpZip = tempnam($this->config['export']['tmp_dir'] ?? sys_get_temp_dir(), 'langzip_');
        $zip = new ZipArchive;
        $zip->open($tmpZip, ZipArchive::OVERWRITE);

        $count = 0;
        foreach ($pairs as $pair) {
            $locale = $pair['locale'];
            $group  = $pair['group']; // null => JSON
            $path = $this->resolvePath($locale, $group);

            if (!is_file($path)) {
                $this->ensureEmptyFile($path, is_null($group));
            }

            $inZipPath = is_null($group) ? "{$locale}.json" : "{$locale}/{$group}.php";
            $zip->addFile($path, $inZipPath);

            $count++;
            if ($count >= ($this->config['export']['max_files'] ?? 10000)) break;
        }

        $zip->close();
        return $tmpZip;
    }

    public function resolvePath(string $locale, ?string $group): string
    {
        $roots = $this->langRoots();
        $isJson = is_null($group);

        foreach ($roots as $root) {
            $p = $isJson ? "{$root}/{$locale}.json" : "{$root}/{$locale}/{$group}.php";
            if (is_file($p)) return $p;
        }

        $first = $roots[0] ?? resource_path('lang');
        return $isJson ? "{$first}/{$locale}.json" : "{$first}/{$locale}/{$group}.php";
    }

    public function ensureEmptyFile(string $path, bool $json): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        if ($json) {
            if (!is_file($path)) file_put_contents($path, "{}\n");
        } else {
            if (!is_file($path)) file_put_contents($path, "<?php\n\nreturn [];\n");
        }
    }

    protected function langRoots(): array
    {
        $roots = [];
        foreach ($this->config['paths'] ?? [] as $base) {
            if ($base === base_path('Modules')) {
                foreach (glob(base_path('Modules/*/Resources/lang')) as $m) {
                    $roots[] = $m;
                }
            } else {
                $roots[] = $base;
            }
        }
        return array_values(array_unique(array_filter($roots)));
    }
}
