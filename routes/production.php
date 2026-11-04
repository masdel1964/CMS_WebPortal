<?php

use App\Http\Controllers\ProductionMasterController;
use Illuminate\Support\Facades\Route;

foreach (array_keys(ProductionMasterController::definitions()) as $entity) {
    Route::prefix("produzione/$entity")->name("produzione.$entity.")->group(function () use ($entity) {
        Route::get('/', [ProductionMasterController::class, 'index'])->defaults('entity', $entity)->name('index');
        Route::post('/', [ProductionMasterController::class, 'store'])->defaults('entity', $entity)->name('store');
        Route::patch('/{record}', [ProductionMasterController::class, 'update'])->whereNumber('record')->defaults('entity', $entity)->name('update');
        Route::delete('/{record}', [ProductionMasterController::class, 'destroy'])->whereNumber('record')->defaults('entity', $entity)->name('destroy');
    });
}

Route::get('/produzione/calendari', [\App\Http\Controllers\ProductionScheduleController::class, 'index'])->name('produzione.calendari.index');
Route::patch('/produzione/calendari', [\App\Http\Controllers\ProductionScheduleController::class, 'update'])->name('produzione.calendari.update');

Route::get('/produzione/statistiche', [\App\Http\Controllers\ProductionStatisticsController::class, 'index'])->name('produzione.statistiche.index');
