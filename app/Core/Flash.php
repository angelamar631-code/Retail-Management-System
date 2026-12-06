<?php
declare(strict_types=1);

namespace App\Core;

final class Flash
{
    public static function add(string $type, string $message): void
    {
        $allowedTypes = ['success', 'danger', 'warning', 'info'];
        if (!in_array($type, $allowedTypes, true)) {
            throw new \InvalidArgumentException('Unsupported flash message type.');
        }

        $_SESSION['_flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function consumeAll(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return is_array($messages) ? $messages : [];
    }
}
