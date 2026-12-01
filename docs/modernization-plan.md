# Modernization plan

## Phase 1 — foundation (this increment)

Create a responsive PHP entry point, establish a MariaDB schema, add secure response headers, and document the current risks. The legacy pages remain available while the new home page becomes the migration target.

## Phase 2 — catalog and content

Move all menu items, prices, availability, images, opening hours, and contact settings into MariaDB. Add an admin-only catalog screen with authorization, validation, and audit timestamps.

## Phase 3 — cart and ordering

Build a server-backed cart and checkout flow. Recalculate totals from database prices on the server, validate delivery details, add CSRF protection, create order and order-item records in a transaction, and add rate limiting for repeated submissions.

## Phase 4 — accounts and operations

Add optional customer accounts with Argon2id password hashing, secure sessions, email verification, and password reset. Add an operations dashboard for status transitions with role-based access and an audit trail.

## Phase 5 — payments and production hardening

Integrate a compliant payment provider without storing card data. Add webhook signature verification, idempotency, retries, backups, monitoring, dependency scanning, HTTPS, production secrets, and a deployment checklist for the chosen host.

## Recommended repository shape

```text
config/                 environment-aware configuration
database/               schema, migrations, and seed data
public/                 browser-facing assets and front controller (future)
src/                    application services, repositories, validation
templates/              reusable PHP views (future)
tests/                  unit and request tests (future)
docs/                   audit and deployment documentation
```

## Definition of done for the first production release

Menu browsing, checkout, order confirmation, admin status updates, and contact requests must work against MariaDB; all input must be validated and escaped; authorization and CSRF protections must be tested; secrets must be supplied by the environment; logs must not contain passwords or payment data; and a restore-tested database backup must exist.
