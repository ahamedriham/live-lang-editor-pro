
<?php

use Illuminate\Support\Facades\Route;
use YourVendor\LangEditor\Http\Controllers\LangController;
use YourVendor\LangEditor\Http\Controllers\ExportController;
use YourVendor\LangEditor\Http\Middleware\Authorize;

Route::middleware(['auth:sanctum', Authorize::class])
    ->prefix('api/lang-editor')
    ->group(function () {
        Route::get('locales', [LangController::class, 'locales']);
        Route::get('keys', [LangController::class, 'index']);
        Route::post('save', [LangController::class, 'save']);
        Route::post('bulk-save', [LangController::class, 'bulkSave']);

        Route::get('download/file', [ExportController::class, 'downloadFile']);
        Route::post('download/changed', [ExportController::class, 'downloadChangedZip']);
        Route::post('download/all', [ExportController::class, 'downloadAllZip']);
    });
