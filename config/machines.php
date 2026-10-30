<?php

// Il portale consulta lo snapshot pubblicato dall'acquisizione esterna.
return [
    'status_file' => env('MACHINES_STATUS_FILE', base_path('runtime/opcua/machine_status_normalized.json')),
    'refresh_seconds' => env('MACHINES_REFRESH_SECONDS', 10),
];
