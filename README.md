# Retail Inventory System

A lightweight PHP MVC foundation for a single-store retail inventory application.

## Requirements

- PHP 8.5 with PDO MySQL enabled
- MariaDB 10.11.19
- Apache with `mod_rewrite` enabled for clean routes (or visit the front controller directly)
- A modern browser

## Project setup

1. Copy `.env.example` to `.env`.
2. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for your local MariaDB installation.
3. The current development database has already been initialized. Do not re-import schema or seed files over a database containing data.
4. Configure Apache's document root to the project's `public/` directory. Alternatively, with XAMPP's default `htdocs` mapping and `mod_rewrite` enabled, open `http://localhost/Retail-Management-System/public/`.
5. Visit the application in a browser.

The application does not execute schema or seed SQL automatically.

## First Administrator account

The first Administrator is created by a one-time CLI setup script. It uses PHP `password_hash()` and refuses to create another Administrator if one already exists.

The schema and three role records are already present in the development database. The setup script creates an Administrator only when none exists. On Windows PowerShell, create the account without placing the password in command history:

```text
$env:RETAIL_ADMIN_NAME = Read-Host "Administrator name"
$env:RETAIL_ADMIN_EMAIL = Read-Host "Administrator email"
$securePassword = Read-Host "Administrator password" -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
try {
    $env:RETAIL_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    & C:\xampp\php\php.exe C:\xampp\htdocs\Retail-Management-System\database\create_admin.php
} finally {
    Remove-Item Env:\RETAIL_ADMIN_PASSWORD -ErrorAction SilentlyContinue
    Remove-Item Env:\RETAIL_ADMIN_NAME -ErrorAction SilentlyContinue
    Remove-Item Env:\RETAIL_ADMIN_EMAIL -ErrorAction SilentlyContinue
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    $securePassword.Dispose()
}
```

The password must be at least 12 characters. After successful account creation, sign in at `http://localhost/Retail-Management-System/public/login` with XAMPP's default `htdocs` mapping, or `/login` when Apache's document root is `public/`. The script requires the database connection settings from `.env` or the process environment.

## Authentication and user management

- Sign in at `/login`; the dashboard and user-management routes require authentication.
- Only Administrators can access `/users` and manage user accounts.
- Inactive users are denied access. Sessions expire after 30 minutes of inactivity by default; set `SESSION_TIMEOUT_SECONDS` to change this value.
- Account removal is not offered. Deactivate accounts to preserve references in stock and audit history.
- State-changing authentication and user-management forms use CSRF tokens.

## Routing and structure

- `public/index.php` is the front controller.
- `app/Controllers` handles request actions.
- `app/Models` is reserved for data access.
- `app/Views` contains templates and the shared layout.
- `app/Core` contains configuration, routing, PDO, and rendering foundations.
- `app/Services` and `app/Helpers` are available for application services and reusable helpers.
- `config/database.php` provides PDO settings.
- `database/schema.sql` defines the nine approved tables.
- `database/seeds/roles.sql` adds the three supported roles.
- `storage/logs` stores application error logs.

The routes include `/login`, `/logout`, `/dashboard`, and Administrator-only user management. Product, category, supplier, and stock CRUD workflows are not implemented yet.

When inventory workflows are added, Stock Out must require a reason. Adjustment approval must re-check that the request is still pending and the product is active, recalculate against current stock, and prevent self-approval. Product deactivation must reject all related pending adjustment requests with a review explanation in the same application transaction; they must not be left unresolved.

## Database connection behavior

`App\Core\Database::connection()` creates a PDO connection using the configured environment values. It sets exception mode, associative fetches, native prepared statements, and strict SQL mode for that database session only.

## Bootstrap assets

Bootstrap 5.3.3 is referenced from jsDelivr. Internet access is required for those CDN assets unless Bootstrap is later hosted locally.

## Security notes

- Keep `.env` private and outside version control.
- Use a restricted database account outside local development.
- Do not expose `database/` or `storage/` through the web document root.
- The database setup script is CLI-only.
- Debug mode should be disabled outside development.
