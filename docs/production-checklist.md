# Chop One Chop Two production checklist

## Implemented in this pass

- MariaDB tables for users, addresses, orders, order items, order events, payments, favourites, contact messages, and audit logs.
- `api.php` JSON endpoints for CSRF, registration, login, logout, current user, menu, order creation, order history, and contact messages.
- Argon2id password hashing, secure session cookies, prepared statements, server-side menu pricing, order transactions, and audit logging.
- Preview search, favourites, food details, quantity controls, basket handoff, demo checkout, and dashboard order status.

## Local PHP setup

1. Use PHP 8.1 or newer. The repository uses strict typing, `password_hash`, JSON APIs, and modern session-cookie options.
2. Import `database/schema.sql` into MariaDB.
3. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the server environment.
4. Serve the repository through Apache or PHP’s built-in server; GitHub Pages only serves the static preview and cannot execute `api.php`.
5. Keep `APP_DEBUG=false` in production and configure the web server to deny access to `.env`, `.git`, and `database/`.

## Remaining production integrations

- Connect the production PHP UI to `api.php` instead of browser-only local storage.
- Add the chosen payment provider webhook and verify payment signatures server-side.
- Add an email/SMS/WhatsApp delivery provider.
- Add scheduled database backups, centralized error monitoring, and automated browser tests.
