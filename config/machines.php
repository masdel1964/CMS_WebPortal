<?php

// Percorsi runtime e parametri dello scanner OPC UA.

return [
    "config_file" => env(
        "MACHINES_CONFIG_FILE",
        base_path("runtime/opcua/machines_config.json")
    ),

    "python_binary" => env("MACHINES_PYTHON_BINARY", "/usr/bin/python3"),
    "python_path" => env("MACHINES_PYTHON_PATH", base_path("runtime/opcua-python")),
    "scanner_script" => env("MACHINES_SCANNER_SCRIPT", base_path("scripts/opcua_scanner_service.py")),
    "public_key_file" => env("MACHINES_PUBLIC_KEY_FILE", base_path("runtime/opcua/certs/juaristi_server_pubkey.pem")),

    // Percorso assoluto del file prodotto dallo scanner Python.
    "status_file" => env(
        "MACHINES_STATUS_FILE",
        base_path("runtime/opcua/machine_status_normalized.json")
    ),

    // Frequenza del browser, indipendente da quella dello scanner.
    "refresh_seconds" => env("MACHINES_REFRESH_SECONDS", 10),
];
