#!/usr/bin/env bash
set -euo pipefail
module_test_project=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
module_test_dir=$(mktemp -d /tmp/portal-modules-check.XXXXXX)
trap '/usr/lib/postgresql/16/bin/pg_ctl -D "$module_test_dir/data" -m fast stop >/dev/null 2>&1 || true; rm -rf -- "$module_test_dir"' EXIT
/usr/lib/postgresql/16/bin/initdb -D "$module_test_dir/data" --no-locale -E UTF8 -A trust > "$module_test_dir/init.log"
/usr/lib/postgresql/16/bin/pg_ctl -D "$module_test_dir/data" -l "$module_test_dir/server.log" -o "-F -k $module_test_dir -p 55441 -c listen_addresses=''" -w start >/dev/null
PORTAL_MODULE_TEST_SOCKET="$module_test_dir" PORTAL_MODULE_TEST_ROOT="$module_test_dir" PORTAL_MODULE_TEST_USER="$(id -un)" php "$module_test_project/scripts/test_modules_isolated.php" | tee "$module_test_dir/result.log"
rg -q "OK ciclo base/modulo verificato" "$module_test_dir/result.log"
