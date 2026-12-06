# Retail Inventory System — Project Handoff

Last verified: 2026-12-06

## Project state

- Local project: `C:\xampp\htdocs\Retail-Management-System`
- Stack: PHP 8.5.13, MariaDB 10.11.19, PDO, Bootstrap 5, MVC
- Git branch at start of Phase 7: `main`, tracking `origin/main`; repository was clean at inspection. Phase 7 changes are currently uncommitted.
- `PROJECT_HANDOFF.md` did not exist before this phase; this file is the initial handoff.
- The current MariaDB schema has the nine expected InnoDB tables and three seeded roles. One active Administrator account exists. QA fixtures were rolled back; existing account and operational data were preserved.
- `APP_DEBUG` now defaults to false. `APP_ENV=production` requires HTTPS. Root Apache rules block the project source, configuration, SQL, logs, environment files, and Git metadata from direct HTTP access.

## Implemented modules

### Authentication and account management

- Session login/logout, password hashing/verification, session ID regeneration, inactivity timeout, active-account checks, CSRF, audit events.
- Administrator-only user management: create, edit/role assignment, activate/deactivate, password reset. Accounts are not deleted.
- Role checks are enforced at route middleware as well as by server-side workflow checks.

### Catalog and stock

- Categories, suppliers, and products support search, paging, create/edit, and activation/deactivation.
- Product quantity is never edited in the product form; new products start at zero.
- Stock In/Out use a locked product row and a database transaction for product quantity, immutable transaction history, and audit event.
- Stock Out requires a reason and rejects quantities exceeding available stock.
- Product deactivation rejects pending adjustment requests atomically; an adjustment requester cannot review their own request.
- Adjustment request submission and Manager/Administrator approve/reject flows are implemented. Approval rechecks pending state and product activity while holding locks, calculates the delta against current stock, and creates a history row only when quantity changes.
- Transaction history includes regular stock movements and adjustment movements, with search, type, and date filters.
- Dashboard counts and recent activity are database-backed.

### Audit and settings

- Audit logs are append-only through application routes and searchable/readable by Administrators.
- Administrators can create and edit typed settings. Secret-like keys are rejected; never store credentials in settings.
- Settings are currently a generic typed key/value store and are not yet wired to change inventory behavior.

## Routes and authorization

- Public: `/login`
- Authenticated: `/dashboard`, `/products`, `/categories`, `/suppliers`, `/inventory/stock-in`, `/inventory/stock-out`, `/transactions`, `/adjustments`, `/adjustments/create`
- Administrator and Manager mutations: catalog write operations; adjustment approval/rejection
- Administrator-only: `/users`, `/audit-logs`, `/settings`
- Logout is POST-only and CSRF-protected.

## Database notes

- Schema source: `database/schema.sql`; role seed: `database/seeds/roles.sql`.
- Do not reimport the schema into this populated database, drop tables, or recreate the database.
- PDO uses native prepared statements, exception mode, associative fetches, and strict session SQL mode.
- During Phase 7 inspection, all nine tables were present, MariaDB reported 10.11.19, and strict session SQL mode was active.
- Temporary QA users, catalog records, adjustment requests, setting rows, transactions, and audits were executed in a database transaction and rolled back. No QA rows remain.
- The application has no committed PHPUnit or other automated regression test suite yet.

## Phase 7 verification performed

- PHP lint passed for all PHP files after implementation.
- Database-backed checks covered authentication service/password verification, inactive accounts, session regeneration/clear, role policy, user profile/role updates, category/supplier/product create/edit/status/uniqueness, zero starting quantity, stock movements, adjustment approval/rejection/no-change/self-review/inactive-product behavior, audit search/write, and settings create/update. Test transactions were rolled back.
- HTTP checks confirmed login is reachable, protected routes redirect unauthenticated users, and direct requests to `.env.example`, SQL/config/source/storage files, Git metadata, and README are denied.
- Browser responsive check at 390px and 1440px found no horizontal overflow on the login screen. Module pages were rendered through their PHP controllers; a logged-in browser-level visual pass was not possible without using the Administrator password.
- The current Administrator password was not read, logged, or requested. Actual browser login with that account remains for the account holder to verify.

## Deployment and security

- Recommended Apache `DocumentRoot` is `C:\xampp\htdocs\Retail-Management-System\public`.
- When using the `htdocs` convenience URL, retain the root `.htaccess`; it blocks direct access to private project paths.
- Copy `.env.example` to a private `.env`, configure a least-privilege database account, and keep `APP_DEBUG=false`.
- For production, configure HTTPS and `APP_ENV=production`; the application refuses an HTTP request that Apache does not identify as HTTPS.
- `.gitignore` excludes `.env`, logs, exports, and uploads. Do not commit credentials, SQL backups, or logs.
- Use a private database backup and restore to a separate empty recovery database before any production cutover.

## Remaining work and known limitations

- Printing and CSV report exports are not implemented.
- Product image upload is not implemented.
- Add and maintain a committed automated regression-test suite.
- Wire selected typed settings into inventory behavior only after requirements are approved.
- Complete a browser-level authenticated desktop/mobile walkthrough with the actual Administrator account holder.
- Production deployment still requires TLS/reverse-proxy validation, a least-privilege database user, backups, and a final environment-specific smoke test.

## Next handoff steps

1. Review uncommitted Phase 7 changes and run `git diff --check`.
2. Run the syntax and database smoke checks from README against the intended deployment environment.
3. Have the Administrator verify login/logout and a basic workflow in the browser without sharing the password.
4. Configure HTTPS and least-privilege database credentials before any public deployment.
5. Commit reviewed source and documentation changes, then push normally to `origin/main`; do not force-push.
