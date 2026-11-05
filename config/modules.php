<?php

return [
    // La versione della base è distinta dalle versioni dei moduli tematici.
    'base_version' => env('PORTAL_BASE_VERSION', '1.0.0'),
    'path' => base_path('modules'),
    'backup_path' => storage_path('app/private/module-backups'),
];
