
<?php

use Illuminate\Support\Facades\Route;
use YourVendor\LangEditor\Http\Middleware\Authorize;

Route::middleware(['web','auth', Authorize::class])
    ->get('/lang-editor', function () {
        return view('lang-editor::panel');
    })->name('lang-editor.panel');
