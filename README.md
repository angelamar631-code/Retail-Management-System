# Retail Inventory System

A single-store PHP MVC retail inventory application using PHP 8.5, PDO, MariaDB 10.11, Bootstrap 5, and session-based authentication.

## Requirements

- Windows with XAMPP (Apache, PHP 8.5, and MariaDB 10.11)
- PHP extensions `pdo_mysql` and `mbstring`
- Apache `mod_rewrite` and `AllowOverride All`
- A browser with JavaScript enabled
- Internet access for the Bootstrap 5.3.3 CDN assets, unless they are hosted locally

## Install and start XAMPP

1. Install a XAMPP build/configuration with PHP 8.5 and MariaDB 10.11.
2. Open the XAMPP Control Panel as an administrator.
3. Start **Apache** and **MySQL** (XAMPP's MySQL control starts its MariaDB server).
4. Confirm PHP CLI and web PHP are both 8.5 and that `pdo_mysql` and `mbstring` are enabled.

## Apache configuration

The recommended setup exposes only `public/` as the document root. For a local virtual host, configure `C:\xampp\apache\conf\extra\httpd-vhosts.conf` with the equivalent of:

```apache
<VirtualHost *:80>
    ServerName retail.local
    DocumentRoot "C:/xampp/htdocs/Retail-Management-System/public"
    <Directory "C:/xampp/htdocs/Retail-Management-System/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add `127.0.0.1 retail.local` to `C:\Windows\System32\drivers\etc\hosts`, then restart Apache. The local URL is `http://retail.local/`.

The XAMPP `htdocs` convenience URL `http://localhost/Retail-Management-System/public/` is also supported. The project-root `.htaccess` denies direct requests to application, configuration, database, storage, Git, and environment files. A `403` for those paths is expected. Do not remove these restrictions to make a sensitive file accessible.

For production, use HTTPS and set `APP_ENV=production`. The front controller rejects production requests that Apache does not identify as HTTPS; the session cookie is Secure in production. Configure TLS at Apache or at a trusted reverse proxy and ensure the web server sets `HTTPS=on` for TLS requests.

## Environment configuration

1. Copy `.env.example` to `.env` in the project root.
2. Set the database host, port, database name, username, and password for the local MariaDB account.
3. Keep `APP_DEBUG=false` unless debugging in an isolated local environment. Production always suppresses debug details.
4. Never commit `.env` or put credentials in Git, source code, settings values, browser output, or a public web directory. `.gitignore` excludes `.env` and `.env.*` other than the example file.

The PDO connection uses native prepared statements, exception mode, associative fetches, and strict SQL mode for the application session. No schema or seed SQL is executed automatically by the application.

## Database setup

The database is already initialized in the current development environment. **Do not import the schema or seed into a database with existing records.**

For a new installation only:

1. Back up any database with a matching name and inspect it before setup.
2. Import `database/schema.sql` only into a new/empty environment. It creates the database and nine InnoDB tables.
3. Check `SELECT COUNT(*) FROM roles`. Import `database/seeds/roles.sql` only if the roles table is empty. The seed uses an upsert, so do not rerun it over a database whose role descriptions must be preserved.
4. Verify the nine tables, foreign keys, three roles, and strict SQL session mode before creating users.

The schema uses `CREATE ... IF NOT EXISTS`; that is not a migration mechanism and does not update an existing schema. Never drop, truncate, or recreate a live database to resolve a setup error.

## Create the first Administrator

Use the CLI-only setup script. It uses `password_hash()`, does not contain a default password, and refuses to create another Administrator when one already exists. The script requires the database settings from `.env` or the process environment.

In PowerShell, enter the password as a secure prompt so it is not placed in command history:

```powershell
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

Choose a unique password of at least 12 characters. The current development database already has an Administrator account; do not run the one-time setup script again there.

## Sign in

- Default XAMPP URL: `http://localhost/Retail-Management-System/public/login`
- Recommended virtual-host URL: `http://retail.local/login`
- When HTTPS is configured, use the corresponding `https://` URL.

Never include account credentials in support requests, logs, screenshots, or source control.

## Modules and permissions

| Module | Administrator | Manager | Staff |
|---|---:|---:|---:|
| Dashboard, catalog viewing, stock movements, transaction history, adjustment requests | Yes | Yes | Yes |
| Create/edit/deactivate categories, suppliers, and products | Yes | Yes | View only |
| Approve/reject adjustment requests | Yes | Yes | No |
| User management, audit log viewing, system settings | Yes | No | No |

- Products start at zero quantity; stock is changed only through stock movement or an approved adjustment.
- Stock In requires an active product and positive quantity. Unit cost is optional.
- Stock Out requires an active product, a positive quantity, and a reason. The database row is locked during the operation, and insufficient stock is rejected.
- Stock changes, transaction history, and audit records are written atomically. Stock history is not editable/deletable through application routes.
- Adjustment approvals lock the product and request, verify the request is still pending and the product is active, use the latest stock quantity, and prevent self-review. An approval with no quantity change is recorded without creating a stock transaction.
- Deactivating a product rejects its pending adjustment requests with review details. A requester cannot be the reviewer for their own request.
- Audit logs are append-only in application workflows and visible to Administrators. Settings are typed database values; they are not intended for secrets, and are not currently wired to change inventory behavior.

## Routes

- `/login`, `/logout`, `/dashboard`
- `/products`, `/categories`, `/suppliers`
- `/inventory/stock-in`, `/inventory/stock-out`, `/transactions`
- `/adjustments`, `/adjustments/create`
- `/users`, `/audit-logs`, `/settings`

State-changing forms use CSRF tokens. Internal routes require an active session and the required role.

## Verification and testing

Run PHP syntax checks from PowerShell:

```powershell
$files = Get-ChildItem C:\xampp\htdocs\Retail-Management-System -Filter *.php -Recurse
foreach ($file in $files) {
    & C:\xampp\php\php.exe -l $file.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP syntax check failed: $($file.FullName)" }
}
```

There is not yet a committed PHPUnit suite. During Phase 7, PHP linting and database-backed CRUD, authentication-service, permission, stock movement, adjustment, audit, and settings checks were run using temporary test data inside transactions and rolled back. The deployed browser login uses the real Administrator account; do not use test credentials in production.

## Backup, GitHub backup, and recovery

### Database backup

Use XAMPP's MySQL tools and a private backup location. `-p` prompts for the MariaDB password rather than putting it in the command:

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction retail_inventory_db > C:\Backups\retail_inventory_db.sql
```

Keep the SQL backup out of the web root and source repository. Protect it as sensitive data.

### GitHub source backup

From the project directory:

```powershell
git status
git remote -v
git add README.md PROJECT_HANDOFF.md .htaccess app config database public
git status
git commit -m "Update retail inventory system"
git push origin main
```

Inspect `git status` before committing. Do not add `.env`, SQL backups, passwords, logs, exports, or uploaded customer data. Authenticate to GitHub through VS Code or a configured SSH key; never put a personal access token in a remote URL. Do not force-push.

### Recovery

1. Back up the current files and database before recovery.
2. Clone/pull the source from GitHub into a fresh project directory and configure Apache's document root to its `public/` directory.
3. Create a private `.env` from `.env.example`; do not restore credentials from source control.
4. Restore the SQL dump into a **separate empty recovery database**, not over the live database. For example, create a new database in phpMyAdmin, then import the dump into that selected database.
5. Point the recovery instance to that database, verify its table/role counts and login, and only then plan any production cutover.
6. Preserve the existing live database until the recovered copy has been verified.

## Troubleshooting

- **Database connection error:** Confirm MariaDB is running, `.env` values match the server, `pdo_mysql` is enabled, and the database exists. Do not put credentials in browser output.
- **Routes return 404:** Confirm Apache `mod_rewrite` is enabled and `AllowOverride All` applies to `public/`; restart Apache after configuration edits.
- **Sensitive paths return 403:** This is intentional. Serve the app from `public/` and use the CLI setup script for administrator provisioning.
- **Production returns “HTTPS is required”:** Configure TLS and ensure Apache/PHP sees `HTTPS=on`; do not disable the production check to use cleartext HTTP.
- **A form reports expiration:** Reload the form and submit it again; state-changing forms require a current session CSRF token.
- **Bootstrap looks unstyled:** Check CDN/network access or host the pinned Bootstrap assets locally.
- **HTTP 500:** Keep `APP_DEBUG=false`; inspect the private `storage/logs/app.log` locally. Never publish the log.

## Project structure

- `public/` — web document root, front controller, CSS, JavaScript, and public assets
- `app/Controllers/` — request handling and authorization-aware workflows
- `app/Models/` — PDO data access
- `app/Services/` — stock movement, adjustment, authentication, and transaction logic
- `app/Views/` — Bootstrap templates and shared layout
- `config/` — environment-based application and database settings
- `database/` — schema, role seed, and CLI administrator setup
- `storage/logs/` — private application error log

## Remaining work

Printing/CSV report exports, optional product image uploads, a committed automated regression-test suite, and wiring selected system settings into application behavior remain future work.
