<?php
declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\AuthController;
use App\Controllers\AdjustmentController;
use App\Controllers\AuditLogController;
use App\Controllers\CategoryController;
use App\Controllers\InventoryController;
use App\Controllers\ProductController;
use App\Controllers\SupplierController;
use App\Controllers\TransactionController;
use App\Controllers\UserController;
use App\Controllers\SettingsController;
use App\Core\Config;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Router;
use App\Core\View;
use App\Models\UserModel;
use App\Services\AuthService;
use App\Services\RolePolicy;

define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . '/storage');
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
define('BASE_URL', $scriptDirectory === '/' || $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/'));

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

require ROOT_PATH . '/app/Core/helpers.php';

$appConfig = require ROOT_PATH . '/config/app.php';
$isProduction = strtolower($appConfig['environment']) === 'production';
$isHttps = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
if ($isProduction && !$isHttps) {
    http_response_code(400);
    exit('HTTPS is required when APP_ENV is production.');
}
$debugEnabled = $appConfig['debug'] && !$isProduction;
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $exception) use ($debugEnabled): void {
    $logMessage = sprintf(
        "[%s] %s in %s:%d\n",
        date(DATE_ATOM),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );
    error_log($logMessage, 3, STORAGE_PATH . '/logs/app.log');

    http_response_code(500);
    $debugMessage = $debugEnabled
        ? $exception->getMessage() . "\n" . $exception->getFile() . ':' . $exception->getLine()
        : '';
    View::render('errors/500', ['title' => 'Application error', 'debugMessage' => $debugMessage]);
});

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => $isHttps || $isProduction,
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($path) || $path === '') {
    $path = '/';
}
if (BASE_URL !== '' && ($path === BASE_URL || str_starts_with($path, BASE_URL . '/'))) {
    $path = substr($path, strlen(BASE_URL));
}
if ($path === '') {
    $path = '/';
}
if ($path !== '/') {
    $path = rtrim($path, '/');
}

$router = new Router();
$dashboardController = new DashboardController();
$userModel = new UserModel();
$authService = new AuthService($userModel);
$authMiddleware = new AuthMiddleware($userModel, $authService, new RolePolicy());
$authController = new AuthController();
$userController = new UserController();
$categoryController = new CategoryController();
$supplierController = new SupplierController();
$productController = new ProductController();
$inventoryController = new InventoryController();
$transactionController = new TransactionController();
$adjustmentController = new AdjustmentController();
$auditLogController = new AuditLogController();
$settingsController = new SettingsController();

$requireLogin = static function (callable $handler) use ($authMiddleware): callable {
    return static function () use ($authMiddleware, $handler): void {
        if ($authMiddleware->requireAuthenticated()) {
            $handler();
        }
    };
};
$requireAdministrator = static function (callable $handler) use ($authMiddleware): callable {
    return static function () use ($authMiddleware, $handler): void {
        if ($authMiddleware->requireRole('Administrator')) {
            $handler();
        }
    };
};
$requireCatalogManager = static function (callable $handler) use ($authMiddleware): callable {
    return static function () use ($authMiddleware, $handler): void {
        if ($authMiddleware->requireAnyRole(['Administrator', 'Manager'])) {
            $handler();
        }
    };
};

$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->post('/logout', $requireLogin([$authController, 'logout']));
$router->get('/', $requireLogin([$dashboardController, 'index']));
$router->get('/dashboard', $requireLogin([$dashboardController, 'index']));
$router->get('/users', $requireAdministrator([$userController, 'index']));
$router->get('/users/create', $requireAdministrator([$userController, 'createForm']));
$router->post('/users/create', $requireAdministrator([$userController, 'create']));
$router->get('/users/edit', $requireAdministrator([$userController, 'editForm']));
$router->post('/users/update', $requireAdministrator([$userController, 'update']));
$router->post('/users/status', $requireAdministrator([$userController, 'setStatus']));
$router->post('/users/password', $requireAdministrator([$userController, 'resetPassword']));
$router->get('/categories', $requireLogin([$categoryController, 'index']));
$router->get('/categories/create', $requireCatalogManager([$categoryController, 'createForm']));
$router->post('/categories/create', $requireCatalogManager([$categoryController, 'create']));
$router->get('/categories/edit', $requireCatalogManager([$categoryController, 'editForm']));
$router->post('/categories/update', $requireCatalogManager([$categoryController, 'update']));
$router->post('/categories/status', $requireCatalogManager([$categoryController, 'setStatus']));
$router->get('/suppliers', $requireLogin([$supplierController, 'index']));
$router->get('/suppliers/create', $requireCatalogManager([$supplierController, 'createForm']));
$router->post('/suppliers/create', $requireCatalogManager([$supplierController, 'create']));
$router->get('/suppliers/edit', $requireCatalogManager([$supplierController, 'editForm']));
$router->post('/suppliers/update', $requireCatalogManager([$supplierController, 'update']));
$router->post('/suppliers/status', $requireCatalogManager([$supplierController, 'setStatus']));
$router->get('/products', $requireLogin([$productController, 'index']));
$router->get('/products/create', $requireCatalogManager([$productController, 'createForm']));
$router->post('/products/create', $requireCatalogManager([$productController, 'create']));
$router->get('/products/edit', $requireCatalogManager([$productController, 'editForm']));
$router->post('/products/update', $requireCatalogManager([$productController, 'update']));
$router->post('/products/status', $requireCatalogManager([$productController, 'setStatus']));
$router->get('/inventory/stock-in', $requireLogin([$inventoryController, 'stockInForm']));
$router->post('/inventory/stock-in', $requireLogin([$inventoryController, 'stockIn']));
$router->get('/inventory/stock-out', $requireLogin([$inventoryController, 'stockOutForm']));
$router->post('/inventory/stock-out', $requireLogin([$inventoryController, 'stockOut']));
$router->get('/transactions', $requireLogin([$transactionController, 'index']));
$router->get('/adjustments', $requireLogin([$adjustmentController, 'index']));
$router->get('/adjustments/create', $requireLogin([$adjustmentController, 'createForm']));
$router->post('/adjustments/create', $requireLogin([$adjustmentController, 'create']));
$router->post('/adjustments/approve', $requireCatalogManager([$adjustmentController, 'approve']));
$router->post('/adjustments/reject', $requireCatalogManager([$adjustmentController, 'reject']));
$router->get('/audit-logs', $requireAdministrator([$auditLogController, 'index']));
$router->get('/settings', $requireAdministrator([$settingsController, 'index']));
$router->get('/settings/create', $requireAdministrator([$settingsController, 'createForm']));
$router->post('/settings/create', $requireAdministrator([$settingsController, 'create']));
$router->get('/settings/edit', $requireAdministrator([$settingsController, 'editForm']));
$router->post('/settings/update', $requireAdministrator([$settingsController, 'update']));
$router->dispatch(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path);
