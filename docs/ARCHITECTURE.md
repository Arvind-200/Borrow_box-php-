# BorrowBox — Architecture

> This document describes the **application that actually runs in this repository**.
> It is a *procedural PHP* application with a small namespaced service/model layer. It is **not**
> an MVC framework app, does not use a front controller with a route table, and does not have a
> `public/` document root.

---

## 1. High-level shape

BorrowBox is a classic XAMPP PHP application:

- Apache serves the project folder directly (`htdocs/borrowbox`).
- Each URL maps to a real `.php` file (for example `browse.php`, `product_view.php`).
- Pages include shared helpers, open a PDO connection, run prepared queries, and render HTML.
- Form submissions go to dedicated handler scripts (`cheak.php`, `save.php`,
  `process_request.php`, `process_review.php`, `process_report.php`, `process_moderation.php`,
  `Product_save.php`, `Product_update.php`, `product_publish.php`, `product_delete.php`).
- A small set of classes in `app/` holds borrow, review, report, and moderation business rules.

```mermaid
flowchart LR
    U[Browser] -->|HTTP| A[Apache / XAMPP]
    A --> P[PHP page or handler]
    P --> F[functions.php helpers]
    P --> D[db.php -> PDO]
    P --> S[app/Services]
    S --> M[app/Models]
    S --> V[app/Validators]
    D --> DB[(MariaDB: borrowbox)]
    M --> DB
    P -->|HTML| U
```

---

## 2. Runtime and layout

| Item | Value |
|---|---|
| Document root | Project folder (`C:\xampp\htdocs\borrowbox`) |
| Entry URL | `http://localhost/borrowbox/` |
| Entry file | `index.php` → redirects to `home.php` |
| Framework | None |
| Autoloader | None; files are included with `require_once` |
| Configuration | Hard-coded in `db.php` (no `.env`) |
| Database | `borrowbox` (MariaDB 10.4 / MySQL 8, InnoDB, `utf8mb4`) |

`db.php` creates both a `mysqli` connection (`$conn`) and a `PDO` connection (`$pdo`). The
running pages use **`$pdo`**; `$conn` is only set up and is not used elsewhere. PDO is configured
with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, and `EMULATE_PREPARES = false`.

---

## 3. Directory responsibilities

| Path | Responsibility |
|---|---|
| `*.php` (root) | Pages and form handlers; each file is a self-contained script |
| `functions.php` | Constants, session bootstrap, CSRF, rate limiting, auth guards, validation, upload helpers, product/review/report rendering, footer and admin shell |
| `db.php` | Database connection (`mysqli` + `PDO`) |
| `header.php` | Shared navigation bar |
| `_product_form.php` | Shared add/edit product form partial |
| `css/style.css` | Blue/white design system and all component styles |
| `js/script.js` | Search suggestions (AJAX) and image preview |
| `uploads/` | Product images; blocked from PHP execution via `.htaccess` |
| `storage/rate_limits/` | JSON rate-limit files; blocked via `.htaccess` |
| `app/Core/Service.php` | Abstract base class |
| `app/Models/` | `BorrowRequest`, `Review`, `Report`, `AdminActivityLog` (active) |
| `app/Services/` | `BorrowRequestService`, `ReviewService`, `ReportService`, `ModerationService` (active) |
| `app/Validators/` | `ReviewValidator`, `ReportValidator` (active) |
| `database/` | SQL dump, migrations, admin bootstrap |
| `docs/` | This documentation |

### Not part of the running app

The following are an **unused MVC skeleton** from an earlier design and are not loaded by any
page: `app/Controllers/*`, `app/Core/Controller.php`, `app/Core/Database.php`,
`app/Middleware/RequireAdmin.php`, `app/Models/Category.php`, `app/Models/PlatformSetting.php`,
`config/routes.php`, `resources/views/*`. They must not be described as the active architecture.

---

## 4. Page pattern

A typical page follows this shape:

```php
require_once __DIR__ . '/functions.php';   // session, helpers, constants
require_once __DIR__ . '/db.php';          // $pdo

$userId = require_active_user($pdo);        // or require_admin(), or no guard for public pages

// read filters from $_GET, validate, run prepared queries with $pdo
// render: <!DOCTYPE html> ... include 'header.php' ... render_footer()
```

A typical handler follows this shape:

```php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { redirect('home.php'); }
verify_csrf('login.php?msg=csrf');
$userId = require_active_user($pdo);

// call a service or run a prepared statement
// redirect (POST/Redirect/GET) with a msg code
```

---

## 5. Authentication and authorisation

- Session bootstrap lives in `start_secure_session()` in `functions.php` and runs on include.
- Login is handled by `cheak.php` (users) and `admin_cheak.php` (admins). Both:
  - verify CSRF,
  - rate-limit by IP,
  - look up the user by email,
  - `password_verify()`,
  - reject `blocked` accounts,
  - `session_regenerate_id(true)`,
  - store `user_id`, `user_name`, `user_role` (plus legacy `uid` / `pd` keys),
  - redirect admins to the admin console.
- Guards:
  - `require_login()` — any session user.
  - `require_active_user($pdo)` — session user whose DB status is `active`; destroys the session
    if the account no longer exists and redirects blocked users.
  - `require_admin($pdo)` — active user whose DB role is `admin`; otherwise 403 + redirect.
- Logout (`logout.php`) is POST + CSRF, clears the session, and redirects to login.
- Password reset: `forgot_password.php` creates a single-use token (rate-limited per IP and
  email); `reset_password.php` validates the SHA-256 token and updates the password. Tokens live
  in `password_resets` and expire after 60 minutes.
- Role and status are always re-read from the database on protected pages.

---

## 6. Request-handling flows

### 6.1 Public page request

```mermaid
sequenceDiagram
    participant B as Browser
    participant A as Apache
    participant P as Page (e.g. browse.php)
    participant H as functions.php
    participant DB as MariaDB

    B->>A: GET /borrowbox/browse.php?...
    A->>P: execute script
    P->>H: require_once functions.php (session, helpers)
    P->>DB: PDO prepared SELECT
    DB-->>P: rows
    P-->>B: HTML (header + results + footer)
```

### 6.2 State-changing request

```mermaid
sequenceDiagram
    participant B as Browser
    participant H as Handler
    participant DB as MariaDB

    B->>H: POST form + csrf_token
    H->>H: method check
    H->>H: verify_csrf()
    H->>H: require_active_user / require_admin
    H->>H: rate limit (where applicable)
    H->>DB: validate + write (transaction for borrow/moderation)
    DB-->>H: result
    H-->>B: 302 redirect with msg code (POST/Redirect/GET)
```

---

## 7. Service layer (what it actually does)

### `BorrowRequestService`

Used by `process_request.php`.

- `createRequest()` — validates product, owner, dates, message, duplicates, and accepted state.
- `acceptRequest()` — owner only; `Pending` → `Accepted`; product → `Not Available`.
- `rejectRequest()` — owner only; `Pending` → `Rejected`.
- `cancelRequest()` — borrower only; `Pending`/`Accepted` → `Cancelled`; restores availability.
- `completeRequest()` — owner only; `Accepted` → `Completed`; restores availability.
- `transition()` — wraps each change in a transaction with `SELECT … FOR UPDATE` on the request
  and product rows.
- Throws exceptions with codes `403`, `404`, `409`, `422`, which handlers map to redirect codes.

### `ReviewService`

Used by `product_view.php`, `process_review.php`, and `ModerationService`.
(`borrow_requests.php` uses the `Review` model directly to find already-reviewed borrows.)

- `createReview()` — only the borrower of a `Completed` request; one review per borrow;
  validates rating/comment; recalculates product and user ratings.
- `recalculateProductRating()` / `recalculateUserRating()` — recompute averages from
  `status = 'visible'` reviews only.
- `getProductSummary()`, `getProductReviews()` — paginated visible reviews.
- `findReviewableRequest()`, `findReviewableRequestById()`, `findExistingReview()`.

### `ReportService`

Used by `process_report.php`.

- `createReport()` — validates target type/id/reason/description.
- Rejects self-reports, non-reportable targets, and duplicate open reports.
- Relies on the unique index `uq_one_open_report_per_target` as a final guard.

### `ModerationService`

Used by `process_moderation.php`.

- User actions: `warnUser`, `blockUser`, `unblockUser`.
- Product actions: `hideProduct`, `removeProduct`, `restoreProduct`.
- Review actions: `hideReview`, `removeReview`, `restoreReview`.
- Report actions: `resolveReport` (with resolution action), `dismissReport`.
- All actions run in transactions, lock target rows, enforce rules (no self-block, no blocking
  admins, required reasons for destructive actions), update ratings when reviews change, and
  write to `admin_activity_logs`.

### `PasswordResetService`

Used by `forgot_password.php` and `reset_password.php`.

- `requestReset()` — looks up an active account, invalidates older unused tokens, stores a
  SHA-256 token hash with a 60-minute expiry, and writes the reset link to the dev mail log.
- `resetPassword()` — locks the token row with `SELECT … FOR UPDATE`, updates the password hash,
  marks the token used, and invalidates sibling tokens in one transaction.
- `sendResetLink()` — local XAMPP sink at `storage/password_resets/mail.log`; replace with SMTP
  for production.

### Models and validators

- `BorrowRequest`, `Review`, `Report`, `AdminActivityLog`, `PasswordReset` provide typed row
  objects and static finders / save methods using prepared statements.
- `ReviewValidator`, `ReportValidator`, and `PasswordResetValidator` normalise and validate input
  and return `[$data, $errors]`.

---

## 8. Data access conventions

- All user input reaches SQL through PDO prepared statements.
- Search terms are escaped for `LIKE` (`\`, `%`, `_`).
- Status filters are validated against allow-lists before being used.
- Sort options are mapped through a `match` to fixed SQL fragments.
- Money is `DECIMAL(10,2)`; dates are `DATE`; statuses are `ENUM`.
- Borrow transitions and moderation use transactions and row locks.

---

## 9. Security controls

| Control | Implementation |
|---|---|
| Password storage | `password_hash()` / `password_verify()` |
| Session hardening | `use_strict_mode`, `use_only_cookies`, `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, `gc_maxlifetime` 7200s |
| Session fixation | `session_regenerate_id(true)` on login and password change |
| CSRF | `csrf_field()` on forms; `verify_csrf()` on POST handlers |
| SQL injection | PDO prepared statements, no string concatenation of user input |
| XSS | `e()` / `htmlspecialchars(ENT_QUOTES)` on output |
| Upload abuse | size ≤ 5 MB, MIME allow-list, `getimagesize()`, random names, `.htaccess` |
| Brute force | file-based rate limiting (see table below) |
| Authorisation | ownership checks (`require_owned_product`) and DB-backed role/status guards |
| Headers | `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy` |
| Direct access | `.htaccess` in `uploads/`, `storage/`, `database/` |

### Rate limits

| Bucket | Key | Limit |
|---|---|---|
| `login` | IP | 10 / 900 s |
| `admin_login` | IP | 5 / 900 s |
| `signup` | IP | 5 / 3600 s |
| `product_create` | user id | 10 / 3600 s |
| `review_create` | user id | 20 / 3600 s |
| `report_create` | user id | 10 / 3600 s |
| `forgot_password_ip` | IP | 5 / 900 s |
| `forgot_password_email` | email | 5 / 900 s |

Borrow request creation is **not** rate-limited.

---

## 10. Upload pipeline

1. Form posts `multipart/form-data` with `csrf_token`.
2. Handler calls `store_product_image()`.
3. Checks upload error, size (`PRODUCT_IMAGE_MAX_BYTES`), `is_uploaded_file()`.
4. Detects real MIME with `finfo` and validates it against `PRODUCT_ALLOWED_MIME`.
5. Confirms it is a real image with `getimagesize()`.
6. Saves to `uploads/` with a random 16-hex-character name and the correct extension.
7. On update, the old image is deleted after a successful DB write.
8. On delete, the product image is removed after the row is deleted.

---

## 11. Error handling

- Pages wrap database reads in `try/catch (PDOException)`, log via `error_log()`, and show a
  friendly message or empty state.
- Handlers catch service exceptions and map codes to redirect `msg` values:
  `403 → forbidden`, `404 → not_found`, `409 → conflict`, `422 → invalid`, else `error`.
- Missing products return HTTP 404 and a friendly page.
- Non-POST access to handlers redirects or returns 403/400.
- Technical details are logged; stack traces and SQL errors are never shown to users.

---

## 12. Front-end architecture

- Bootstrap 5.3 is loaded from CDN on every page; `css/style.css` overrides it with the BorrowBox
  blue/white design system.
- `js/script.js` provides two behaviours:
  - search suggestions against `search_suggestions.php` (debounced, keyboard navigable),
  - local image preview for `data-image-preview-input` / `[data-image-preview]`.
- Shared UI helpers in `functions.php`: `render_product_card()`, `render_star_rating()`,
  `render_report_form()`, `render_footer()`, `render_admin_shell_start()/end()`.
- The admin console uses its own sidebar shell rendered by `functions.php`.

---

## 13. Extension points (safe to change)

- Add new categories/conditions/availability by editing the constants in `functions.php`
  (and aligning any existing rows).
- Add new report reasons in `report_reasons()` and the `reports.reason` enum.
- Add new moderation actions by extending `ModerationService` and `process_moderation.php`.
- Add rate limiting to borrow creation by calling `rate_limit_exceeded()` / `rate_limit_hit()`
  in `process_request.php` before `createRequest()`.

## 14. Things to avoid

- Do not document or wire up the unused MVC skeleton as if it were live.
- Do not import `database/seed.sql` (incompatible schema).
- Do not trust client-supplied role/owner ids; keep server-side checks.
- Do not expose DB credentials, password hashes, or personal data in output or docs.
