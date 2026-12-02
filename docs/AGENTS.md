# AGENTS.md — BorrowBox

Instructions for anyone (human or coding agent) working on this repository at
`C:\xampp\htdocs\borrowbox`.

---

## 1. Project overview

BorrowBox is a local, peer-to-peer item borrowing and lending marketplace built with **core PHP
and MySQL/MariaDB**. Users can both borrow and lend; admins moderate users, listings, reviews,
and reports.

It is a **procedural PHP application** with a small namespaced service/model/validator layer.
It is **not** an MVC framework app, does not use a front controller or route table, and does not
have a `public/` document root.

## 2. Documentation reading order

1. `docs/PROJECT_SPEC.md` — scope and features.
2. `docs/ARCHITECTURE.md` — how the running app is structured.
3. `docs/DATABASE.md` — live schema and invariants.
4. `docs/UI_UX_GUIDELINES.md` — the real blue/white design system.
5. `docs/PHASES.md` — what is complete and what remains.
6. `docs/AGENTS.md` — these rules.

Read only the docs relevant to the task after the first orientation.

---

## 3. Technology rules

- **Backend:** core PHP 8.1+ (tested on 8.2.12), no framework.
- **Database:** MySQL 8 / MariaDB 10.4, accessed with **PDO prepared statements**.
- **Auth:** PHP sessions with `password_hash()` / `password_verify()`.
- **Front end:** HTML5, CSS3, Bootstrap 5.3 (CDN), vanilla JavaScript.
- **Forbidden:** React, Node.js, Express, MongoDB, Mongoose, Composer packages, JS build tools,
  or any second CSS/JS framework, unless explicitly approved.
- Do not add `.env`-based configuration; configuration lives in `db.php` and `functions.php`.

---

## 4. Actual architecture rules

- **Pages** are root-level `.php` files (for example `browse.php`, `product_view.php`). Each page
  includes `functions.php` and `db.php`, runs its queries, and renders HTML.
- **Handlers** are root-level `.php` files (for example `process_request.php`,
  `Product_save.php`, `process_moderation.php`). They validate, act, and redirect (PRG).
- **Shared helpers** live in `functions.php` (constants, session, CSRF, rate limits, auth guards,
  validation, uploads, render helpers).
- **Business rules** belong in `app/Services/*`; **row models/finders** in `app/Models/*`;
  **input validators** in `app/Validators/*`.
- **Do not use the unused MVC skeleton:** `app/Controllers/*`, `app/Core/Controller.php`,
  `app/Core/Database.php`, `app/Middleware/RequireAdmin.php`, `app/Models/Category.php`,
  `app/Models/PlatformSetting.php`, `config/routes.php`, `resources/views/*`. It is not loaded by
  the running app. Do not present it as the architecture or build new features on it without an
  explicit decision to migrate.
- Do not move the app to a `public/` docroot as part of an unrelated change.

---

## 5. PHP coding standards

- PHP 8.1+; add `declare(strict_types=1);` to new files that contain classes or handlers.
- New classes: one class per file, `PascalCase`; methods `camelCase`; DB columns `snake_case`.
- Type declarations on parameters and return types where practical.
- Keep page logic thin; move reusable business rules into services.
- Escape all view output with `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- No `var_dump`, `print_r`, or debug output in committed code.
- No comments unless they explain non-obvious intent.
- Match the existing procedural style rather than introducing a new pattern.

---

## 6. Database rules

- Database name: `borrowbox`. Engine InnoDB, `utf8mb4`, `utf8mb4_general_ci`.
- **Setup uses `database/exisit_borrowbox.sql`.**
- **Never instruct anyone to import `database/seed.sql`** — it targets a schema that does not
  exist and will fail.
- Tables: `users`, `products`, `borrow_requests`, `reviews`, `reports`,
  `admin_activity_logs`, `password_resets`.
- Status values are fixed:
  - user role `user` / `admin`; status `active` / `blocked`;
  - product moderation `active` / `hidden` / `removed`; availability `Available` / `Not Available`;
  - borrow `Pending` / `Accepted` / `Rejected` / `Cancelled` / `Completed`;
  - review `visible` / `hidden` / `removed`;
  - report `Open` / `Resolved` / `Dismissed`.
- Respect the generated-column unique indexes:
  - one Accepted request per product,
  - one Pending request per borrower/product,
  - one review per borrow per reviewer,
  - one open report per reporter/target.
- Use transactions plus `SELECT … FOR UPDATE` for accept/reject/cancel/complete and for
  moderation actions.
- Do not drop or alter a table without an explicit task and a migration under
  `database/migrations/`.
- Known issue: `products.user_id` has **no foreign key**; do not assume it does. Fixing this is a
  separate, approved task.

---

## 7. Security requirements (non-negotiable)

- Hash passwords; never log or store plaintext.
- PDO prepared statements only; never concatenate user input into SQL.
- Verify CSRF tokens on every state-changing request (`csrf_field()` / `verify_csrf()`).
- Regenerate the session ID on login, logout, and password change.
- Reload role and status from the database (`require_active_user`, `require_admin`); never trust
  session role alone or client-supplied ids.
- Enforce ownership server-side (`require_owned_product`) as well as in the UI.
- Validate uploads by size (≤ 5 MB), real MIME, and `getimagesize()`; randomise file names; allow
  only JPEG, PNG, GIF, WebP.
- Keep rate limiting on login, admin login, signup, product creation, review creation, and
  report creation.
- Never expose secrets, hashes, emails, or moderation internals in public output.
- Escape all output; never show stack traces or SQL errors.

### Known security gap

- Borrow request creation in `process_request.php` is **not** rate-limited. Adding it is a valid,
  approved-scope improvement; use the existing `rate_limit_*` helpers.

---

## 8. UI/UX requirements

- Follow `docs/UI_UX_GUIDELINES.md`.
- Use the **blue/white** system (`--bb-primary: #0878e8`) and Bootstrap 5.3 utilities.
- Do **not** use the legacy `--clay-*`, `--teal-*`, `--marigold-*`, `--ink-*`, `--sand-*` tokens.
- Reuse shared classes (`.bb-*`, `.home-*`) and `functions.php` render helpers; do not invent
  one-off styles.
- Keep primary actions blue, destructive actions red, and status text-labelled.
- Provide clear empty, error, and success states; confirm destructive actions.
- Maintain keyboard access, visible focus, semantic landmarks, labelled forms, and AA contrast.
- No page-level horizontal overflow at 360, 390, 768, 1024, or 1440 px.

---

## 9. File organization

- Root: pages and handlers.
- `functions.php`: shared helpers and constants.
- `db.php`: connection only.
- `app/Services`, `app/Models`, `app/Validators`, `app/Core/Service.php`: active classes.
- `css/style.css`, `js/script.js`: front-end assets.
- `uploads/`: product images (execution blocked via `.htaccess`).
- `storage/rate_limits/`: runtime rate-limit JSON (blocked via `.htaccess`).
- `database/`: SQL dump, migrations, admin bootstrap (blocked via `.htaccess`).
- `docs/`: documentation.
- Do not create files outside the task's scope.

---

## 10. Testing and verification

- Run `php -l` on every changed PHP file.
- Exercise the affected flow manually as guest, user, and admin where relevant.
- For UI work, check 360, 390, 768, 1024, and 1440 px, plus keyboard focus.
- Verify CSRF rejection and ownership checks still work.
- Never claim a test passed unless it was actually run.
- Do not introduce Node-based test tooling; PHPUnit or a small PHP runner is acceptable.

---

## 11. Development workflow

1. Read the relevant docs and inspect only related files.
2. State the objective, scope, and files to change.
3. Implement the smallest complete change.
4. Run `php -l` and focused manual checks.
5. Review the diff for unrelated changes.
6. Update the matching docs when behaviour, schema, or UI changes.
7. Stop; do not start an unrelated phase without approval.

---

## 12. Feature rules

- Derive ownership and roles server-side.
- Use POST/Redirect/GET for mutations.
- Validate server-side even when client validation exists.
- Keep borrow state transitions explicit and reject invalid transitions.
- Do not add payments, chat, maps, KYC, email verification, or AI features unless approved.
- Do not invent ratings, review counts, distances, safety claims, or statistics.
- Remove dead controls instead of leaving placeholders.
- Do not describe unimplemented features as working.

---

## 13. Error handling

- Convert known exceptions into 403/404/409/422/429 responses or flash/redirect codes.
- Show friendly messages; log technical details without secrets.
- Re-render forms with old input and field errors on validation failure.
- Handle concurrent conflicts gracefully with a retry message.
- Never expose stack traces or SQL errors to users.

---

## 14. Dependency rules

- Do not add Composer packages, JS libraries, or CDNs without explicit approval.
- Bootstrap 5.3 is already used via CDN; keep customisations in `css/style.css`.
- Prefer the PHP standard library and PDO.
- No front-end framework or bundler.

---

## 15. Unrelated-file rule

- Do not modify files outside the task scope.
- Do not overwrite existing documentation without a verified backup.
- Do not delete `.bak` files, legacy skeleton files, or sample data as part of an unrelated task.
- If a required file is missing, report it instead of guessing.

---

## 16. Documentation updates

Keep these in sync with code changes:

- Requirements or scope → `docs/PROJECT_SPEC.md`
- Structure, flows, security → `docs/ARCHITECTURE.md`
- Schema, keys, invariants → `docs/DATABASE.md`
- Visual rules or components → `docs/UI_UX_GUIDELINES.md`
- Progress or sequencing → `docs/PHASES.md`
- Agent rules → `docs/AGENTS.md`
- Setup, features, diagrams → `README.md`

When in doubt, update the docs in the same change as the code.
