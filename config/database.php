<?php
declare(strict_types=1);

use App\Core\Config;

return [
    'host' => Config::env('DB_HOST', '127.0.0.1'),
    'port' => (int) Config::env('DB_PORT', '3306'),
    'database' => Config::env('DB_DATABASE', 'retail_inventory_db'),
    'username' => Config::env('DB_USERNAME', 'root'),
    'password' => Config::env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
];
