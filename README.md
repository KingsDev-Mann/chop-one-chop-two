# Chop One Chop Two

Modern food ordering platform for Lagos and beyond.

The preview is in `preview/`. Open `preview/index.html` or serve the repository with the included preview server for the interactive demo.

## Run locally on WAMP

1. Ensure Apache and MariaDB are running.
2. Create the database and seed the first menu items:

   ```text
   mariadb -u root -p < database/schema.sql
   ```

3. Open `http://localhost/Chop1Chop2/`.

The first version uses the local defaults `127.0.0.1:3306`, database `chop1chop2`, user `root`, and an empty password. For any non-local environment, provide `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` through the web server environment and never commit those values.

If MariaDB has not been configured yet, the home page intentionally renders a clearly marked preview menu so the visual work can be reviewed without hiding a database failure.

## Current entry points

- `index.php` — secure, responsive modernization target.
- `preview/` — connected browser preview with home, menu, recommendations, about, contact, order, payment, login, and signup flows.
- `database/schema.sql` — MariaDB schema and seed menu data.
- `config/database.php` — PDO connection with prepared statements and `utf8mb4`.
- `docs/security-audit.md` — initial audit findings and security baseline.
- `docs/modernization-plan.md` — staged path from prototype to production ordering platform.
- `e-com.html`, `chop1chop2pg2.html`, `Chop1Chop2pg3.html` — legacy pages retained during migration.

## Important boundary

The current increment does not accept orders, process payments, or authenticate users yet. Those features should be added behind server-side validation, CSRF protection, authorization, transactions, and tests as described in the modernization plan.

## Preview-only account and operations flow

The browser preview includes localStorage-backed demo accounts, cart state, orders, payment confirmation, customer dashboard, and admin order status controls. The requested admin demo credential is `kingsman_dev` with password `admin 2026!`. This credential is intentionally only a local preview convenience; replace it with server-side password hashing, role-based authorization, secure sessions, and environment-managed secrets before production.
