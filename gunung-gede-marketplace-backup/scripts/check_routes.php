<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$routes = Illuminate\Support\Facades\Route::getRoutes();
foreach ($routes->getRoutesByName() as $name => $route) {
    if (str_contains($name, 'dashboard') || str_contains($name, 'admin') || str_contains($name, 'user') || str_contains($name, 'home')) {
        echo "$name -> {$route->uri()}\n";
    }
}
