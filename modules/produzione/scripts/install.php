<?php

// Procedura CLI dedicata; installazione e aggiornamenti non passano dallo scheduler.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__, 3);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$exit = Illuminate\Support\Facades\Artisan::call('modules:manage', ['operation' => 'install', 'code' => 'produzione']);
echo Illuminate\Support\Facades\Artisan::output();
if ($exit === 0) {
    foreach (['route:cache', 'view:cache'] as $command) {
        $exit = Illuminate\Support\Facades\Artisan::call($command);
        echo Illuminate\Support\Facades\Artisan::output();
        if ($exit !== 0) break;
    }
}
exit($exit);
