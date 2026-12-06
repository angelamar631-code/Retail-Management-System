# Security Review — Phase 7

## Confirmed findings

The targeted review found three issues. All three have been remediated and the fixes were verified as described below.

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | Project root `.htaccess` (was missing) | N/A; added access rules at 1-14 | Apache previously had no project-root access rules, so application/configuration/database files, logs, Git metadata, and documentation could be requested directly over HTTP. | 10/10 |
| 2 | 🟠 HIGH | `public/index.php` | 77 (before fix) | The session cookie was marked Secure only when PHP detected HTTPS, while production HTTP was not rejected. A production deployment over HTTP could expose session cookies in transit. | 9/10 |
| 3 | 🟡 MEDIUM | `config/app.php`; `public/index.php` | 9; 67-69 (before fix) | Debug mode defaulted to enabled and the exception page could display exception details and source paths to users. | 10/10 |

## Remediations

1. Added project-root Apache rules in `.htaccess`. They disable directory indexes, deny environment files and documentation, and block direct requests to `app/`, `config/`, `database/`, `storage/`, and `.git/`. Serving only `public/` as the document root remains the recommended deployment configuration.
2. The front controller now rejects requests that are not HTTPS when `APP_ENV=production`; production session cookies are Secure, HttpOnly, and SameSite=Lax.
3. `APP_DEBUG` now defaults to false. Exception details are shown only when debugging is explicitly enabled outside production; production always suppresses them.

## Verification results

- Direct HTTP checks returned **403** for `README.md`, `PROJECT_HANDOFF.md`, `database/schema.sql`, `config/database.php`, application source, storage logs, and `.git/config`.
- The public login route returned **200**; an unauthenticated request to `/public/users` redirected with **302**.
- A PHP CLI check confirmed the default debug setting is false. A production-mode non-HTTPS check confirmed the front controller rejects the request.
- PHP syntax validation passed for all **64** PHP files.
- Read-only PDO verification succeeded: all nine expected tables exist, all use InnoDB, the three expected roles are present, and strict SQL mode is active.
- `.env` was absent from the working tree and the Git ignore rule for `.env` was confirmed. This report contains no credentials.

## Verification limits

The production HTTPS guard was exercised in PHP CLI, not through a live production TLS/reverse-proxy deployment. Validate HTTPS detection and Secure cookie delivery in the final hosting environment. The review was a targeted application/configuration review, not an external penetration test.

## Scope

This file documents the three confirmed findings and their verification. Its creation does not alter application behavior. The associated documentation commit should contain only `SECURITY-REVIEW.md`; unrelated Phase 7 changes remain outside that commit.
