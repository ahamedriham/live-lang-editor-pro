
<?php

namespace YourVendor\LangEditor\Repositories;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use YourVendor\LangEditor\Contracts\LangRepository;
use YourVendor\LangEditor\Support\ArrayFile;
use YourVendor\LangEditor\Support\JsonFile;

class FileLangRepository implements LangRepository
{
    public function __construct(protected array $config) {}

    public function locales(): array
    {
        $locales = [];
        foreach ($this->langRoots() as $root) {
            if (!is_dir($root)) continue;
            foreach (glob($root.'/*', GLOB_ONLYDIR) as $dir) {
                $locales[] = basename($dir);
            }
            foreach (glob($root.'/*.json') as $json) {
                $locales[] = basename($json, '.json');
            }
        }
        return array_values(array_unique($locales));
    }

    public function groups(string $locale): array
    {
        $groups = [];
        foreach ($this->langRoots() as $root) {
            $path = $root.'/'.$locale;
            if (!is_dir($path)) continue;
            foreach (glob($path.'/*.php') as $php) {
                $groups[] = basename($php, '.php');
            }
        }
        return array_values(array_unique($groups));
    }

    public function all(string $locale, ?string $group, ?string $q = null, int $page = 1, int $perPage = 50): array
    {
        [$data, $path] = $this->readLocaleGroup($locale, $group);
        $out = [];
        foreach ($this->flatten($data) as $key => $value) {
            $hay = Str::lower($key.' '.(string)$value);
            if ($q && !Str::contains($hay, Str::lower($q))) continue;
            $out[] = [
                'key' => $key,
                'value' => $value,
                'path' => $path,
                'group' => $group,
            ];
        }
        $total = count($out);
        $items = array_slice($out, ($page-1)*$perPage, $perPage);
        return compact('items','total','page','perPage');
    }

    public function put(string $locale, ?string $group, string $key, ?string $value, $actor = null): array
    {
        [$data, $path, $isJson] = $this->readLocaleGroup($locale, $group, true);

        $flat = $this->flatten($data);
        $old = $flat[$key] ?? null;
        $flat[$key] = $value;
        $data = $this->expand($flat);

        if ($isJson) {
            JsonFile::write($path, $data);
        } else {
            ArrayFile::write($path, $data);
        }

        if (($this->config['audit']['enabled'] ?? false)) {
            DB::table($this->config['audit']['table'] ?? 'translation_audit')->insert([
                'locale' => $locale,
                'group' => $group,
                'key' => $key,
                'old_value' => $old,
                'new_value' => $value,
                'user_id' => $actor?->id ?? null,
                'path' => $path,
                'committed_at' => Carbon::now(),
            ]);
        }

        return [
            'locale' => $locale,
            'group' => $group,
            'key' => $key,
            'old' => $old,
            'new' => $value,
            'path' => $path,
        ];
    }

    protected function readLocaleGroup(string $locale, ?string $group, bool $createIfMissing = false): array
    {
        $roots = $this->langRoots();
        $isJson = is_null($group);

        foreach ($roots as $root) {
            $path = $isJson
                ? $root."/{$locale}.json"
                : $root."/{$locale}/{$group}.php";

            if (is_file($path)) {
                $data = $isJson ? JsonFile::read($path) : ArrayFile::read($path);
                return [$data, $path, $isJson];
            }
        }

        $first = $roots[0] ?? resource_path('lang');
        $path = $isJson ? $first."/{$locale}.json" : $first."/{$locale}/{$group}.php";
        if ($createIfMissing) {
            if ($isJson) JsonFile::write($path, []); else ArrayFile::write($path, []);
        }
        $data = $isJson ? JsonFile::read($path) : ArrayFile::read($path);
        return [$data, $path, $isJson];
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

    protected function flatten(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $k => $v) {
            $key = $prefix === '' ? $k : "$prefix.$k";
            if (is_array($v)) {
                $result += $this->flatten($v, $key);
            } else {
                $result[$key] = $v;
            }
        }
        ksort($result);
        return $result;
    }

    protected function expand(array $flat): array
    {
        $result = [];
        foreach ($flat as $key => $value) {
            Arr::set($result, $key, $value);
        }
        return $result;
    }
}
