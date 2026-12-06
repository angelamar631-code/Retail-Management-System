<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], array $flashMessages = []): void
    {
        $viewPath = dirname(__DIR__) . '/Views/' . self::safeViewPath($view) . '.php';
        $layoutPath = dirname(__DIR__) . '/Views/layouts/main.php';

        if (!is_file($viewPath) || !is_file($layoutPath)) {
            throw new \RuntimeException('A requested view could not be found.');
        }

        extract($data, EXTR_SKIP);
        $content = self::capture($viewPath, $data, $flashMessages);
        require $layoutPath;
    }

    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function capture(string $viewPath, array $data, array $flashMessages): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewPath;

        return (string) ob_get_clean();
    }

    private static function safeViewPath(string $view): string
    {
        if (!preg_match('#^[a-zA-Z0-9_/-]+$#', $view) || str_contains($view, '..')) {
            throw new \InvalidArgumentException('Invalid view name.');
        }

        return str_replace('\\', '/', $view);
    }
}
