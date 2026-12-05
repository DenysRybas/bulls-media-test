<?php

use App\Http\Controllers\ImportRunController;
use App\Http\Controllers\SheetTabController;
use App\Http\Controllers\SpreadsheetController;
use App\Http\Controllers\SpreadsheetImportController;
use App\Http\Controllers\TableMappingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(static function () {
    Route::redirect('dashboard', '/spreadsheets')->name('dashboard');

    Route::post('spreadsheets/import', [SpreadsheetImportController::class, 'storeAll'])->name('spreadsheets.import-all');
    Route::post('spreadsheets/{spreadsheet}/import', [SpreadsheetImportController::class, 'store'])->name('spreadsheets.import');
    Route::resource('spreadsheets', SpreadsheetController::class);

    Route::resource('spreadsheets.sheet-tabs', SheetTabController::class)
        ->only(['store', 'update', 'destroy'])
        ->shallow();

    Route::resource('sheet-tabs.table-mappings', TableMappingController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->shallow();

    Route::resource('import-runs', ImportRunController::class)->only(['index', 'show']);
});

require __DIR__.'/settings.php';
