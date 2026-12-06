# Retail Inventory System

A lightweight PHP MVC retail inventory application for a single store. It provides session-based authentication, role-protected catalog management, transactional stock movement, and a live inventory dashboard.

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

## Inventory features

- Products, categories, and suppliers have searchable lists, create/edit forms, and activation controls. Catalog records are deactivated rather than deleted.
- Administrator and Manager roles can manage catalog records. Staff can view the catalog. All authenticated roles can record stock movements and view transaction history.
- New products start with zero quantity. Product forms do not accept inventory quantity changes.
- Stock In requires an active product and positive quantity; unit cost and notes are optional.
- Stock Out requires an active product, a positive quantity, and a reason. The database row is locked during each movement, and insufficient stock is rejected.
- Product quantity, immutable transaction history, and audit records are written in one database transaction.
- Deactivating a product rejects its pending adjustment requests with review details in the same transaction. Adjustment request submission and approval screens are not part of this phase.
- The dashboard uses database counts for active products, low-stock and out-of-stock products, categories, suppliers, and recent stock movements.
- Transaction history supports search, movement type, and date filters. Reports, CSV export, and optional product image upload remain future work.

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

Routes include `/login`, `/logout`, `/dashboard`, `/users`, `/products`, `/categories`, `/suppliers`, `/inventory/stock-in`, `/inventory/stock-out`, and `/transactions`. Catalog mutation routes are restricted to Administrators and Managers; user management remains Administrator-only.

Adjustment approval is not implemented in this phase. Before it is added, its workflow must re-check that a request is pending and its product is active, calculate the change from the latest quantity while locking the product row, prevent self-approval, and write approval plus any stock transaction atomically. No-change approvals should not create stock transactions.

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
