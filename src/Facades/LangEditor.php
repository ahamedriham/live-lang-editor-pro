
<?php

namespace YourVendor\LangEditor\Facades;

use Illuminate\Support\Facades\Facade;

class LangEditor extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \YourVendor\LangEditor\Contracts\LangRepository::class;
    }
}
