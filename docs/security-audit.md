# Chop One Chop Two — initial security audit

**Audit date:** 1 December 2026  
**Scope:** the three legacy HTML pages and the repository structure as found.

## Executive summary

The current site is a static prototype, not yet an online ordering system. Static HTML is not automatically unsafe, but any page becomes vulnerable when it accepts unvalidated input, loads untrusted scripts, exposes secrets, or relies on a backend that does not use safe queries. The current prototype has no backend, database, authentication, payment flow, or server-side validation yet, so the highest-risk work is ahead of us rather than hidden inside the HTML.

## Findings

| ID | Severity | Finding | Remediation direction |
|---|---|---|---|
| SEC-001 | High | No server-side order/contact handling exists. | Add PHP request handlers with allow-listed fields, validation, CSRF tokens, and prepared statements. |
| SEC-002 | High | No database or access-control boundary exists. | Use MariaDB with least-privilege credentials; keep credentials in environment variables, never in Git. |
| SEC-003 | High | CDN Bootstrap is loaded without an integrity policy and the page has no CSP. | Self-host production dependencies or pin them with SRI; add restrictive headers. |
| SEC-004 | Medium | Forms have no `method`, `action`, labels/IDs, or input validation. | Use accessible, server-validated forms and explicit success/error states. |
| SEC-005 | Medium | Inline styles, malformed markup, duplicate meta tags, absolute positioning, and `<marquee>` make the UI brittle. | Consolidate into semantic templates and a responsive stylesheet. |
| SEC-006 | Medium | Images/videos have missing or incorrect paths, missing alt text, and empty media types. | Normalize paths, add alt text, lazy-load non-critical images, and validate media references. |
| SEC-007 | Medium | Contact details and placeholder text are hard-coded into pages. | Move business settings into configuration/content tables and protect admin editing. |
| SEC-008 | Low | No error handling, logging, backups, tests, dependency manifest, or deployment instructions. | Add environment-aware logging, migrations/seeds, automated checks, and a deployment runbook. |

## Security baseline for the next increments

- All user input is validated on the server and escaped on output.
- All SQL uses PDO prepared statements with emulation disabled.
- Passwords, API keys, and database credentials stay outside tracked files.
- State-changing requests use CSRF protection; authentication uses secure, HttpOnly, SameSite cookies.
- Production responses use CSP, `nosniff`, frame protection, strict referrer policy, and HTTPS.
- Orders are immutable snapshots: item name and price are copied into `order_items` so later menu edits cannot rewrite history.
- Payment data is never stored in this application; use a PCI-compliant payment provider when that phase begins.

## Not yet audited

The repository does not yet contain authentication, checkout, payment, admin, or API code. Those areas require a second audit immediately after implementation, including dependency scanning and authenticated/unauthenticated request testing.
