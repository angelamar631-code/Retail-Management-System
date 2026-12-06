<?php
declare(strict_types=1);

use App\Core\Config;

return [
    'name' => Config::env('APP_NAME', 'Retail Inventory System'),
    'environment' => Config::env('APP_ENV', 'development'),
    'debug' => filter_var(Config::env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
];
