<?php

use App\Services\Modules\ModuleCatalog;
use Illuminate\Support\Facades\Route;

// Le rotte sono stabili nella cache; il middleware controlla lo stato a ogni richiesta.
foreach (app(ModuleCatalog::class)->all() as $code => $package) {
    $file = $package['path'].'/routes/web.php';
    if (is_file($file)) {
        Route::middleware('module:'.$code)->group($file);
    }
}
