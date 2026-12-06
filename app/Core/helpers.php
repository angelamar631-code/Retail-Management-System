<?php
declare(strict_types=1);

use App\Core\View;

function e(string|int|float|null $value): string
{
    return View::escape($value);
}

function app_url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}
