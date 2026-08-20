# CreativeQuad Production Agent Instructions

These instructions apply to every change made to `creativequad.pro`.

## Primary directive

Implement only the requested change. Preserve the website's existing functionality, styling, integrations, security controls, payment processing, authentication, enrollment workflow, and student access.

Never expand the scope merely because related code could be refactored, upgraded, renamed, reorganized, or cleaned up.

## Protected production systems

The following systems are protected and must remain unchanged unless the user explicitly requests a specific change to one of them:

- Xendit and all other payment integrations
- Checkout and invoice creation
- API clients and endpoints
- Webhooks, callbacks, and signature verification
- API keys, secrets, tokens, and environment variables
- Orders and payment-status processing
- Offline GCash processing
- Authentication, sessions, cookies, and password resets
- Student enrollment and paid-access activation
- LMS and Community access control
- Administrator authorization
- Payment and enrollment emails
- Payment-related database models, columns, and migrations

Do not modify protected systems for ordinary content, styling, video, curriculum, dashboard, or layout requests.

## Explicit-instruction override

Protected systems may be changed only when the user explicitly requests a specific change to them.

When such an instruction is given:

1. Change only the exact integration or behavior named by the user.
2. Do not interpret it as permission to modify adjacent systems.
3. Explain the affected production workflow and material risks before implementation.
4. Create timestamped backups of every affected file.
5. Preserve existing API keys, webhook URLs, routes, request fields, status values, and database compatibility unless the user explicitly instructs otherwise.
6. Prefer test mode and non-destructive verification.
7. Never initiate a real charge, refund, payment approval, cancellation, account activation, or other irreversible transaction without separate explicit authorization.
8. Run focused tests for the requested change and regression checks for checkout, payment confirmation, enrollment, authentication, and paid LMS access.
9. If the instruction is ambiguous about production payment behavior, stop and ask for clarification.

## Before making changes

1. Inspect the current production configuration and the exact files involved.
2. Preserve all existing user changes, including unrelated uncommitted or production-only changes.
3. Create timestamped backups of every file that will be changed.
4. Back up both production Vite manifests before any asset deployment.
5. Identify the last known-good CSS bundle, JavaScript bundle, and manifests.
6. Confirm that the requested work does not unintentionally affect a protected system.

## Scope discipline

- Implement only the requested behavior or design.
- Do not perform unrelated refactors or dependency upgrades.
- Do not rename routes, controllers, methods, request fields, database fields, statuses, environment variables, or webhook URLs unless explicitly requested.
- Do not expose, print, log, commit, or return secrets or private customer information.
- Do not delete the last known-good production assets.

## Payment and checkout safety

Unless explicitly requested, do not modify:

- Xendit configuration or service classes
- `config/services.php` payment settings
- `.env` payment values
- Checkout controllers or routes
- Payment-method identifiers
- Invoice creation logic
- Callback, redirect, success, or failure URLs
- Webhook routes or handlers
- Webhook verification
- Payment-status mapping
- Pending-payment behavior
- Course price, test price, discounts, or currency
- Order confirmation or enrollment logic
- Student-access activation
- Payment confirmation emails
- Admin payment approval tools

Front-end checkout changes must preserve:

- Form action URLs and HTTP methods
- CSRF protection
- Input names and values
- Hidden fields
- Validation behavior
- Payment-method values
- JavaScript event behavior
- Redirect and status handling

Never test by creating a real charge or live invoice unless separately authorized.

## Authentication and access safety

Unless explicitly requested, do not modify:

- Login and logout
- Password reset
- Session or cookie configuration
- Authentication middleware
- Authorization policies
- Administrator access
- Paid-student middleware
- LMS access rules
- Community access rules

Preserve this complete workflow:

`Customer checkout → payment invoice → payment/webhook confirmation → completed order → student account/enrollment → paid LMS access → confirmation email`

## CSS and asset-build safety

1. Never build from a partial project.
2. The build environment must include the complete Laravel project, especially:
   - `resources/views`
   - `resources/css`
   - `resources/js`
   - `package.json`
   - `package-lock.json`
   - `vite.config.js`
   - `scripts/verify-build.mjs`
3. Always run `npm run build`.
4. Never run Vite directly or bypass `scripts/verify-build.mjs`.
5. The CSS build guard must pass.
6. Do not deploy a stylesheet smaller than 150 KB or one missing required landing-page, LMS, admin, or shared utility selectors.
7. Never use a page-specific stylesheet as the global Vite stylesheet.
8. Keep Community-specific recovery CSS isolated to Community pages.
9. Deploy each generated hashed asset and its matching `manifest.json` together.
10. Update both production build locations consistently.
11. Do not overwrite or remove the last known-good CSS, JavaScript, or manifests.

## Deployment procedure

1. Back up all affected source files and both manifests with timestamps.
2. Make the smallest necessary source changes.
3. Build from the complete project using `npm run build`.
4. Stop if the build guard fails.
5. Inspect the generated manifest and confirm the expected CSS and JavaScript entries.
6. Deploy the hashed assets first.
7. Deploy the matching manifests only after the assets exist in both production build locations.
8. Deploy source/template changes.
9. Clear and compile Laravel views using PHP 8.4.
10. Run non-destructive regression checks.

Do not manually edit a manifest to point to an unrelated or page-specific stylesheet.

## Required regression checks

Before declaring completion, verify as applicable:

- Public landing page
- Login page
- Password-reset pages
- Checkout page
- Payment-method selection
- Checkout form structure and submission target
- Payment success and pending-payment pages
- Student LMS dashboard
- Curriculum modules and videos
- Community page
- Admin dashboard
- Admin order and payment views

Confirm that these render and behave normally:

- Logos and branding
- SVG icons
- Navigation and links
- Cards and panels
- Typography and spacing
- Responsive layouts
- Sticky sidebars
- Page-specific styling
- Module expansion
- Video playback behavior
- Resource links

For payment-related verification, use read-only inspection or safe test mode. Do not create a real transaction.

## Change audit

Before completion:

1. Compare final changes with the original files.
2. Confirm that no unexpected files changed.
3. Report every modified production file.
4. Confirm that protected payment, API, authentication, enrollment, and access-control files remained unchanged unless specifically requested.

## Failure and rollback

If a build, deployment, or regression check fails:

1. Stop further deployment.
2. Restore the last known-good source files when affected.
3. Restore both last known-good manifests.
4. Restore the matching CSS and JavaScript bundles.
5. Clear Laravel's compiled views with PHP 8.4.
6. Verify that production has returned to the known-good state.
7. Report the failure and rollback accurately.

Never leave production pointing to a missing, incomplete, mismatched, or page-specific global asset.

## Completion criteria

Do not say the task is complete until all of the following are true:

- The exact requested change works.
- Existing functionality remains intact.
- The full-project build succeeds.
- The CSS build guard passes.
- Hashed assets and manifests match in both production locations.
- Laravel views compile successfully using PHP 8.4.
- Required regression checks pass.
- Protected systems remain unchanged unless explicitly requested.
- No real or irreversible financial action was performed without explicit authorization.
- A rollback path remains available.

## One-shot instruction

When receiving a new task, follow this rule:

> Implement only my requested change on creativequad.pro. Follow this entire AGENTS.md before editing, building, deploying, testing, or reporting completion. Preserve all existing styling and functionality. Treat payment, API, webhook, authentication, enrollment, and student-access systems as protected unless I explicitly request a specific change to one of them; even then, change only the exact item requested and use non-destructive verification.
