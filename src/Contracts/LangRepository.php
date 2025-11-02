
<?php

namespace YourVendor\LangEditor\Contracts;

interface LangRepository
{
    public function locales(): array;
    public function groups(string $locale): array;
    public function all(string $locale, ?string $group, ?string $q = null, int $page = 1, int $perPage = 50): array;
    public function put(string $locale, ?string $group, string $key, ?string $value, $actor = null): array;
}
