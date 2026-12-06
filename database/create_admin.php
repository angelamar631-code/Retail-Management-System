<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/app/Core/Config.php';
Config::loadEnvironment(ROOT_PATH . '/.env');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = ROOT_PATH . '/app/' . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$name = trim(Config::env('RETAIL_ADMIN_NAME'));
$email = strtolower(trim(Config::env('RETAIL_ADMIN_EMAIL')));
$password = Config::env('RETAIL_ADMIN_PASSWORD');

putenv('RETAIL_ADMIN_PASSWORD');
unset($_ENV['RETAIL_ADMIN_PASSWORD']);

if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    fwrite(STDERR, "Set valid RETAIL_ADMIN_NAME and RETAIL_ADMIN_EMAIL environment variables.\n");
    exit(1);
}
if ($password === '' || strlen($password) < 12) {
    fwrite(STDERR, "Set RETAIL_ADMIN_PASSWORD to a unique password of at least 12 characters.\n");
    exit(1);
}

try {
    $pdo = Database::connection();
    $pdo->beginTransaction();

    $roleStatement = $pdo->prepare("SELECT id FROM roles WHERE name = :name LIMIT 1");
    $roleStatement->execute(['name' => 'Administrator']);
    $roleId = $roleStatement->fetchColumn();
    if ($roleId === false) {
        throw new RuntimeException('Administrator role is missing. Import database/seeds/roles.sql first.');
    }

    $countStatement = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id = :role_id');
    $countStatement->execute(['role_id' => $roleId]);
    if ((int) $countStatement->fetchColumn() > 0) {
        throw new RuntimeException('An Administrator account already exists; this setup command is one-time only.');
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (role_id, name, email, password_hash, is_active)
         VALUES (:role_id, :name, :email, :password_hash, 1)'
    );
    $insert->execute([
        'role_id' => $roleId,
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    $pdo->commit();
    fwrite(STDOUT, "Administrator account created successfully.\n");
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Administrator setup failed: " . $exception->getMessage() . "\n");
    exit(1);
} finally {
    $password = '';
}
