<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = []): void
    {
        View::render($view, $data, Flash::consumeAll());
    }

    protected function redirect(string $path, int $statusCode = 303): void
    {
        header('Location: ' . app_url($path), true, $statusCode);
        exit;
    }
}
