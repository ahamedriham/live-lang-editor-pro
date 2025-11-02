
<?php

namespace YourVendor\LangEditor\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Gate;

class Authorize
{
    public function handle($request, Closure $next)
    {
        abort_unless(Gate::allows(config('lang-editor.ability')), 403);
        return $next($request);
    }
}
