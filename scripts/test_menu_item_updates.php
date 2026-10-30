<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\MenuItem;
use App\Models\MenuSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

function verifyMenu(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
    echo 'OK '.$message.PHP_EOL;
}

$section = MenuSection::where('key', 'produzione')->firstOrFail();
$item = $section->items()->where('route_name', 'produzione.macchine.index')->firstOrFail();
$originalRoute = $item->route_name;
$update = Route::getRoutes()->getByName('menu.items.update');
$save = function (array $values) use ($app, $update, &$item, $section): void {
    $request = Request::create('/menu/voci/'.$item->id, 'PATCH', array_replace([
        'menu_section_id' => $section->id, 'label' => $item->label, 'url' => '',
        'sort_order' => 1, 'is_active' => 1,
    ], $values));
    $app->instance('request', $request);
    $request->setLaravelSession($app['session']->driver());
    $route = clone $update;
    $route->bind($request);
    $route->setParameter('menuItem', $item);
    $request->setRouteResolver(fn () => $route);
    $route->run();
    $item->refresh();
};
DB::beginTransaction();
try {
    $save(['sort_order' => 1]);
    verifyMenu($item->route_name === $originalRoute && $item->sort_order === 1, 'riordino conserva la pagina originale');
    $save(['label' => 'Macchine (verifica temporanea)']);
    verifyMenu($item->route_name === $originalRoute && $item->href() === route($originalRoute), 'rinomina conserva il collegamento funzionante');
    $save(['url' => '/info']);
    verifyMenu($item->route_name === null && $item->href() === '/info', 'URL personalizzato ancora modificabile');
    $save(['url' => '']);
    verifyMenu($item->usesGeneratedPage(), 'voce senza collegamento genera una pagina contestuale');
    $generatedRoute = $item->route_name;
    $save(['label' => 'Pagina rinominata per verifica', 'sort_order' => 2]);
    verifyMenu($item->route_name === $generatedRoute && $item->usesGeneratedPage(), 'riordino e rinomina conservano anche la pagina contestuale');
} finally {
    DB::rollBack();
}
verifyMenu(MenuItem::findOrFail($item->id)->route_name === $originalRoute, 'dati di prova annullati');
