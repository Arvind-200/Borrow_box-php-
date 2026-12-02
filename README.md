# BorrowBox

BorrowBox is a local, peer-to-peer item **borrowing and lending marketplace** built with
**core PHP and MySQL/MariaDB**. Neighbours can list the things they own, browse what is
available nearby, send borrowing requests with dates, and leave a review after a completed
borrow. Administrators moderate listings, reviews, users, and reports.

This document describes the **working application as it exists in this repository**. It is
written for a college project submission (BCA) and for anyone who wants to run the app on
XAMPP. The older `borrowbox_php` / MVC / `public/` / `.env` / Composer instructions that used
to be in this file were aspirational and do not match the code; they have been replaced.

---

## 1. What this project is

- **Idea:** a community "library of things". Instead of buying a drill, tent, or book for one
  use, you borrow it from someone nearby for a daily rate.
- **Two roles:** `user` (can both borrow and lend) and `admin` (moderation only).
- **Two account states:** `active` and `blocked`.
- **No money changes hands inside the app.** The daily price is displayed so people can agree
  on a rate; payment and hand-over happen offline between the two people.

---

## 2. Features that are actually implemented

### Public (no login)

- Home page with hero search, category shortcuts, and the newest public listings.
- Browse page with keyword search, category, area, availability, min/max daily price, sorting
  (`recommended`, `price_asc`, `price_desc`, `newest`), pagination, and removable filter chips.
- Categories page listing product categories **and** areas with live counts.
- Product detail page: image, price, condition, location, owner, ratings, reviews, related items.
- AJAX search suggestions (products and categories) for the search inputs.
- Register and login pages.
- Reporting requires login; report forms appear on product pages for logged-in non-owners.

### Logged-in user

- Profile page: update name/phone/location and change password.
- Add a product with an image (JPG, PNG, GIF, or WebP, max 5 MB).
- Edit, delete, publish, or unpublish own products.
- "My Products" list with All / Published / Drafts filters.
- "My Requests" and "Incoming Requests" lists with status filters and pagination.
- Create a borrow request with start/end dates and an optional message.
- Accept or reject incoming requests (owner).
- Cancel a pending/accepted request (borrower).
- Mark an accepted borrow as returned/completed (owner).
- Leave a 1–5 star review with an optional comment after a borrow is completed.
- Report a product, a user, or a review.

### Administrator

- Separate admin login page (admins are also redirected to the console after normal login).
- User management: search by status, paginate, block or unblock accounts.
- Reports management: filter by status, paginate, resolve or dismiss reports.
- Moderation service supports warning users, blocking/unblocking users, hiding/removing/
  restoring products, hiding/removing/restoring reviews, and resolving reports with an action.
- Admin activity is written to `admin_activity_logs`.

### Not included (be honest in the report)

- Online payments or escrow.
- Chat / in-app messaging or notifications.
- Maps, geolocation, distance calculation.
- KYC, identity verification, email verification, forgot-password flow.
- Wishlist / favourites.
- Multiple images per product (one image per product).
- Real-time updates.
- Borrow request creation is **not** rate-limited (see §13).

---

## 3. Technology stack

| Layer | Technology |
|---|---|
| Language | PHP 8.2 (procedural pages + a small number of namespaced classes) |
| Database | MariaDB 10.4 / MySQL 8 (InnoDB, `utf8mb4`) |
| DB access | `mysqli` (connection bootstrap) and `PDO` prepared statements (queries) |
| Server | Apache via XAMPP |
| Front end | HTML5, Bootstrap 5.3 (CDN), custom `css/style.css`, vanilla `js/script.js` |
| Auth | PHP sessions + `password_hash()` / `password_verify()` |
| Build tools | None — no Composer, no npm, no bundler, no `.env` |

> The project does **not** use a framework, an ORM, a JavaScript build step, or the `public/`
> document-root layout. It runs directly from the project folder.

---

## 4. Requirements

- XAMPP with **Apache**, **PHP 8.1+** (tested on 8.2.12), and **MySQL/MariaDB** (tested on
  MariaDB 10.4.32).
- A web browser.
- The project folder placed at `C:\xampp\htdocs\borrowbox` (Windows) or the equivalent
  `htdocs/borrowbox` path.

---

## 5. Quick start (XAMPP)

1. **Start XAMPP** and make sure **Apache** and **MySQL** are running.

2. **Create the database** (the app expects the name `borrowbox`):
   - Open `http://localhost/phpmyadmin/`, or
   - run: `mysql -u root -e "CREATE DATABASE borrowbox CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"`

3. **Import the schema + sample data**:
   - In phpMyAdmin select the `borrowbox` database → **Import** → choose
     `database/exisit_borrowbox.sql` → **Go**.
   - This file is a phpMyAdmin dump of the real working schema. It creates the six tables,
     indexes, foreign keys, and a small set of sample rows.

   > ⚠️ **Do not import `database/seed.sql`.** That file is an outdated draft that references
   > tables and columns that do not exist in the live schema (`categories`, `tags`,
   > `product_images`, `product_tags`, `platform_settings`, `owner_id`, `title`, `area`, …).
   > Importing it will fail. The authoritative dump is `database/exisit_borrowbox.sql`.

4. **Check the connection** in `db.php`. It currently points at:
   - host `localhost`, database `borrowbox`, user `root`, empty password (XAMPP defaults).
   - If your MySQL credentials differ, edit `db.php` accordingly. There is **no** `.env` file.

5. **Make sure uploads and storage are writable**:
   - `uploads/` must be writable by Apache (product images are stored there).
   - `storage/rate_limits/` is created automatically at runtime; the parent `storage/` must be
     writable.

6. **Open the app**:
   ```
   http://localhost/borrowbox/
   ```
   `index.php` simply redirects to `home.php`.

7. **Create your own account** through **Sign Up** (`regi.php`). The sample dump contains old
   test accounts with unusable passwords — do not rely on them.

8. **Create the first administrator.** There is no default admin password and no web-based
   bootstrap page. Promote an existing active account from the command line:
   ```
   cd C:\xampp\htdocs\borrowbox
   C:\xampp\php\php.exe database\bootstrap_admin.php you@example.com
   ```
   Then log in normally (admins are redirected to the console) or use `admin_login.php`.

---

## 6. Project structure (actual)

```
borrowbox/
├─ index.php                 # redirects to home.php
├─ home.php                  # landing page
├─ browse.php                # search + filters + pagination
├─ categories.php            # categories and areas
├─ product_view.php          # product detail, borrow form, reviews, reports
├─ login.php / regi.php      # auth screens
├─ cheak.php / save.php      # login and registration handlers
├─ forgot_password.php       # request a password reset link
├─ reset_password.php        # set a new password from a reset link
├─ logout.php                # logout handler
├─ profile.php               # profile + password change
├─ header.php                # shared navigation
├─ functions.php             # helpers, constants, validation, rate limiting, UI partials
├─ db.php                    # mysqli + PDO connection to `borrowbox`
│
├─ product_add.php           # add listing form
├─ product_edit.php          # edit listing form
├─ _product_form.php         # shared product form partial
├─ Product_save.php          # create handler
├─ Product_update.php        # update handler
├─ product_publish.php       # publish/unpublish handler
├─ product_delete.php        # delete handler
├─ product_list.php          # "My Products"
│
├─ borrow_requests.php       # my/incoming requests + actions
├─ process_request.php       # borrow lifecycle handler
├─ process_review.php        # review creation handler
├─ process_report.php        # report creation handler
│
├─ admin_login.php           # admin login screen
├─ admin_cheak.php           # admin login handler
├─ admin_users.php           # user management
├─ admin_reports.php         # report management
├─ process_moderation.php    # admin moderation handler
│
├─ search_suggestions.php    # JSON suggestions endpoint
│
├─ app/                      # used helper classes
│  ├─ Core/Service.php
│  ├─ Models/BorrowRequest.php, Review.php, Report.php, AdminActivityLog.php, PasswordReset.php
│  ├─ Services/BorrowRequestService.php, ReviewService.php, ReportService.php, ModerationService.php, PasswordResetService.php
│  └─ Validators/ReviewValidator.php, ReportValidator.php, PasswordResetValidator.php
│
├─ css/style.css             # blue/white design system
├─ js/script.js              # search suggestions + image preview
├─ uploads/                  # uploaded product images (+ .htaccess)
├─ storage/                  # runtime rate-limit files (+ .htaccess)
│
├─ database/
│  ├─ exisit_borrowbox.sql   # authoritative schema + sample data (import this)
│  ├─ bootstrap_admin.php    # CLI: promote an account to admin
│  ├─ migrations/            # incremental phase migrations (reference)
│  ├─ seed.sql               # OUTDATED draft — do not import
│  └─ *.sql                  # per-table reference dumps
│
└─ docs/                     # project documentation
```

### Legacy / unused files

The repository still contains an **unused MVC skeleton** from an earlier plan:
`app/Controllers/*`, `app/Core/Controller.php`, `app/Core/Database.php`,
`app/Middleware/RequireAdmin.php`, `app/Models/Category.php`,
`app/Models/PlatformSetting.php`, `config/routes.php`, and `resources/views/*`.
None of the running pages load these files. They are kept for reference only and should not be
described as the active architecture. There are also `.bak` files and a few developer scripts
(`check_docs.php`, `gen_hashes.php`, `run_migration.php`, `test_db.php`) that are not part of the
user-facing app.

---

## 7. Database overview

The live database is named **`borrowbox`** and contains six tables:

| Table | Purpose |
|---|---|
| `users` | Accounts, role (`user`/`admin`), status (`active`/`blocked`), ratings, warning count |
| `products` | Listings, owner, category, condition, price, location, image, publish + moderation state |
| `borrow_requests` | Date range, message, status, decision/cancel/complete audit columns |
| `reviews` | 1–5 rating + comment tied to a completed borrow request |
| `reports` | Reports on products, users, or reviews, with resolution fields |
| `admin_activity_logs` | Audit trail of moderation actions |

Full column definitions, keys, and invariants are in [`docs/DATABASE.md`](docs/DATABASE.md).

---

## 8. Pages and handlers

| Page / handler | Access | Responsibility |
|---|---|---|
| `index.php` | public | Redirect to `home.php` |
| `home.php` | public | Hero, categories, latest public listings |
| `browse.php` | public | Search, filters, sort, pagination |
| `categories.php` | public | Category and area index |
| `product_view.php` | public | Detail, reviews, borrow form, report forms |
| `search_suggestions.php` | public | JSON suggestions (min 2 chars) |
| `login.php` / `cheak.php` | guest | Login screen / handler |
| `regi.php` / `save.php` | guest | Registration screen / handler |
| `forgot_password.php` | guest | Request a password reset link |
| `reset_password.php` | guest | Set a new password from a reset token |
| `logout.php` | user | POST logout with CSRF |
| `profile.php` | user | Profile and password update |
| `product_list.php` | user | Own listings |
| `product_add.php` / `Product_save.php` | user | Add listing |
| `product_edit.php` / `Product_update.php` | user | Edit listing |
| `product_publish.php` / `product_delete.php` | user | Publish toggle / delete |
| `borrow_requests.php` | user | My and incoming requests |
| `process_request.php` | user | create / accept / reject / cancel / complete |
| `process_review.php` | user | Create review |
| `process_report.php` | user | Create report |
| `admin_login.php` / `admin_cheak.php` | admin | Admin login |
| `admin_users.php` | admin | User management |
| `admin_reports.php` | admin | Report management |
| `process_moderation.php` | admin | Moderation actions |

### Forgot password

1. A guest opens `forgot_password.php` and submits their email.
2. If an active account exists, a single-use token (60-minute expiry) is created. Only its
   SHA-256 hash is stored in `password_resets`.
3. On this XAMPP setup the reset link is written to `storage/password_resets/mail.log`
   (blocked from web access by `storage/.htaccess`). Replace `sendResetLink()` with SMTP for
   real email delivery.
4. `reset_password.php?token=...` validates the token, updates the password with
   `password_hash()`, marks the token used, and redirects to login.

---

## 9. Borrow lifecycle

A request starts as `Pending` when a borrower submits dates for an available product.

```mermaid
stateDiagram-v2
    [*] --> Pending: borrower sends request
    Pending --> Accepted: owner accepts
    Pending --> Rejected: owner rejects
    Pending --> Cancelled: borrower cancels
    Accepted --> Completed: owner marks returned
    Accepted --> Cancelled: borrower cancels
    Rejected --> [*]
    Cancelled --> [*]
    Completed --> [*]
```

Rules enforced by `app/Services/BorrowRequestService.php`:

- You cannot borrow your own product.
- The product must be published, moderation `active`, and `availability = 'Available'`.
- `end_date` must be on or after `start_date`.
- Message is optional, max 500 characters.
- Only one **Pending** request per borrower per product.
- Only one **Accepted** request per product (enforced by a generated-column unique index).
- Accepting sets the product to `Not Available`.
- Cancelling an Accepted request or completing it sets the product back to `Available`.
- Accept/reject/cancel/complete run inside a transaction with `SELECT … FOR UPDATE`.

---

## 10. Ratings and reviews

- Only the **borrower** of a **Completed** request may review it.
- One review per borrow request (unique index on `borrow_request_id, reviewer_id`).
- Rating is 1–5; comment is optional and limited to 1000 characters.
- After a review is created, hidden, removed, or restored, the product's and the owner's
  `rating_average` and `review_count` are recalculated from **visible** reviews only.
- Public ratings are shown only when `review_count > 0`.

---

## 11. Reporting and moderation

- Logged-in users can report a **product**, **user**, or **review**.
- You cannot report your own content, and you can have only one **Open** report per target.
- Report reasons: `prohibited_item`, `fake_listing`, `scam_fraud`, `wrong_information`,
  `offensive_content`, `duplicate_listing`, `other`.
- Admins can **resolve** (with an action such as warn/block user, hide/remove product or review)
  or **dismiss** a report.
- Moderation actions require a reason where relevant and are logged in `admin_activity_logs`.

---

## 12. Security

- Passwords are hashed with `password_hash()` and checked with `password_verify()`.
- Sessions use `use_strict_mode`, `use_only_cookies`, `HttpOnly`, `SameSite=Lax`, and `Secure`
  when HTTPS is detected. The session ID is regenerated on login, logout, and password change.
- CSRF tokens (`csrf_field()` / `verify_csrf()`) are required on state-changing forms.
- All queries use **PDO prepared statements**; search input is escaped for `LIKE`.
- Output is escaped with `e()` (`htmlspecialchars` with `ENT_QUOTES`).
- Role and status are reloaded from the database on protected pages (`require_active_user`,
  `require_admin`); session role alone is not trusted.
- Uploads are validated by size (≤ 5 MB), real MIME type, and `getimagesize()`; files are stored
  with random names in `uploads/`.
- `uploads/`, `storage/`, and `database/` ship with `.htaccess` files to block direct execution.
- Rate limits are stored as JSON files under `storage/rate_limits/`.

### Rate limits in place

| Action | Bucket | Limit |
|---|---|---|
| Login | `login` | 10 attempts / 15 min per IP |
| Admin login | `admin_login` | 5 attempts / 15 min per IP |
| Signup | `signup` | 5 / hour per IP |
| Product creation | `product_create` | 10 / hour per user |
| Review creation | `review_create` | 20 / hour per user |
| Report creation | `report_create` | 10 / hour per user |

> **Known gap:** borrow request creation (`process_request.php` action `create`) is **not**
> rate-limited.

---

## 13. Diagrams

### 13.1 Overall application flow

```mermaid
flowchart TD
    A[Browser] --> B[index.php]
    B --> C[home.php]
    C --> D{Logged in?}
    D -- No --> E[login.php / regi.php]
    D -- Yes --> F[User area]
    C --> G[browse.php / categories.php]
    G --> H[product_view.php]
    H --> I{Action}
    I -- Borrow --> J[process_request.php]
    I -- Review --> K[process_review.php]
    I -- Report --> L[process_report.php]
    F --> M[product_list.php]
    F --> N[borrow_requests.php]
    F --> O[profile.php]
    M --> P[Product_save / Update / Publish / Delete]
    N --> J
    E --> Q[cheak.php / save.php]
    Q --> F
    R[admin_login.php] --> S[admin_cheak.php]
    S --> T[admin_users.php / admin_reports.php]
    T --> U[process_moderation.php]
    J --> V[(borrowbox DB)]
    K --> V
    L --> V
    P --> V
    U --> V
    G --> V
    H --> V
```

### 13.2 User (general) flow

```mermaid
flowchart LR
    A[Visitor] --> B[Register]
    B --> C[Login]
    C --> D[Browse / Search]
    D --> E[Open product]
    E --> F{Owner?}
    F -- Yes --> G[Manage listing]
    F -- No --> H[Send borrow request]
    H --> I[Track in My Requests]
    I --> J{Owner decision}
    J -- Accept --> K[Borrow in progress]
    J -- Reject --> L[End]
    K --> M[Owner marks returned]
    M --> N[Leave review]
    C --> O[Add / edit listings]
    C --> P[Edit profile / password]
    C --> Q[Report content]
```

### 13.3 Lender (owner) flow

```mermaid
flowchart TD
    A[Login as user] --> B[Add product]
    B --> C[Upload image + set price/location]
    C --> D[Publish listing]
    D --> E[Wait for incoming requests]
    E --> F{Review request}
    F -- Accept --> G[Product set to Not Available]
    F -- Reject --> H[Request closed as Rejected]
    G --> I[Borrower picks up item]
    I --> J[Owner marks returned]
    J --> K[Product set back to Available]
    K --> L[Owner may be reviewed]
    D --> M[Edit / unpublish / delete anytime]
```

### 13.4 Borrower flow

```mermaid
flowchart TD
    A[Login as user] --> B[Search / browse]
    B --> C[Open product detail]
    C --> D{Available and not own?}
    D -- No --> E[Stop / view status]
    D -- Yes --> F[Choose start and end dates]
    F --> G[Optional message]
    G --> H[Submit request]
    H --> I[Pending]
    I --> J{Owner decision}
    J -- Accepted --> K[Arrange pickup offline]
    K --> L[Owner completes borrow]
    L --> M[Leave review]
    I --> N[Cancel while Pending]
    J -- Rejected --> O[Request closed]
```

### 13.5 Administrator flow

```mermaid
flowchart TD
    A[admin_login.php] --> B[admin_cheak.php]
    B --> C{Valid admin?}
    C -- No --> A
    C -- Yes --> D[Admin console]
    D --> E[admin_users.php]
    D --> F[admin_reports.php]
    E --> G[Block / unblock user]
    F --> H{Open report}
    H -- Resolve --> I[Apply action: warn/block/hide/remove]
    H -- Dismiss --> J[Close as Dismissed]
    G --> K[process_moderation.php]
    I --> K
    J --> K
    K --> L[(admin_activity_logs)]
```

### 13.6 Borrow lifecycle (sequence)

```mermaid
sequenceDiagram
    actor Borrower
    actor Owner
    participant App as process_request.php
    participant DB as borrowbox DB

    Borrower->>App: create(product, start, end, message)
    App->>DB: validate + insert Pending
    DB-->>App: request id
    App-->>Borrower: redirect to product
    Owner->>App: accept(request_id)
    App->>DB: BEGIN, lock request + product
    App->>DB: status=Accepted, product=Not Available
    App->>DB: COMMIT
    App-->>Owner: redirect to Incoming
    Owner->>App: complete(request_id)
    App->>DB: status=Completed, product=Available
    App-->>Owner: redirect to Incoming
    Borrower->>DB: review after Completed
```

### 13.7 Entity-relationship diagram

```mermaid
erDiagram
    users ||--o{ products : "owns (user_id)"
    users ||--o{ borrow_requests : "borrows (borrower_id)"
    users ||--o{ borrow_requests : "lends (owner_id)"
    products ||--o{ borrow_requests : "requested_for (product_id)"
    borrow_requests ||--o{ reviews : "reviewed_in (borrow_request_id)"
    users ||--o{ reviews : "writes (reviewer_id)"
    users ||--o{ reviews : "receives (reviewee_id)"
    products ||--o{ reviews : "rated_in (product_id)"
    users ||--o{ reports : "reports (reporter_id)"
    users ||--o{ admin_activity_logs : "acts (admin_id)"

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        enum status
        decimal rating_average
        int review_count
        int warning_count
    }
    products {
        int id PK
        int user_id "no FK in live DB"
        varchar product_name
        varchar category
        varchar product_condition
        decimal rent_per_day
        varchar availability
        varchar location
        varchar image
        tinyint is_published
        enum moderation_status
        decimal rating_average
        int review_count
    }
    borrow_requests {
        int id PK
        int product_id FK
        int owner_id FK
        int borrower_id FK
        date start_date
        date end_date
        enum status
        varchar message
    }
    reviews {
        int id PK
        int borrow_request_id FK
        int product_id FK
        int reviewer_id FK
        int reviewee_id FK
        tinyint rating
        varchar comment
        enum status
    }
    reports {
        int id PK
        int reporter_id FK
        enum target_type
        int target_id
        enum reason
        enum status
        enum resolution_action
    }
    admin_activity_logs {
        int id PK
        int admin_id FK
        varchar action
        varchar target_type
        int target_id
        varchar reason
    }
```

> The diagram shows the relationship the application *assumes*. In the live database,
> `products.user_id` has **no foreign key** (see `docs/DATABASE.md`).

---

## 14. Configuration notes

| Setting | Where | Notes |
|---|---|---|
| DB host / name / user / password | `db.php` | Hard-coded for XAMPP (`borrowbox`, `root`, no password). Change for production. |
| Upload limits | `functions.php` | `PRODUCT_IMAGE_MAX_BYTES = 5 MB`; allowed MIME: JPEG, PNG, GIF, WebP. |
| Categories | `functions.php` | `Tools`, `Electronics`, `Books`, `Sports`, `Other`. |
| Conditions | `functions.php` | `New`, `Like New`, `Good`, `Used`. |
| Availability | `functions.php` | `Available`, `Not Available`. |
| Rate limits | `functions.php` + `storage/rate_limits/` | JSON files, one per bucket + identifier. |
| Admin promotion | `database/bootstrap_admin.php` | CLI only; requires an existing account. |

---

## 15. Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| "Database connection failed." | MySQL not running, wrong DB name, or bad credentials in `db.php` | Start MySQL in XAMPP; confirm the database is named `borrowbox`; check `db.php`. |
| Pages show no styling | `css/style.css` not loaded or wrong URL | Open the site via `http://localhost/borrowbox/`, not the filesystem. |
| Images do not display | `uploads/` missing, not writable, or file name mismatch | Ensure `uploads/` exists and is writable; re-upload the image. |
| Cannot log in | Wrong credentials or blocked account | Register again or unblock via admin; check `users.status`. |
| Admin console returns 403 / redirect | Account is not an admin | Run `php database/bootstrap_admin.php you@example.com`. |
| Import fails | Imported `database/seed.sql` | Use `database/exisit_borrowbox.sql` instead. |
| "Too many login attempts" | Rate limit triggered | Wait for the window to expire (15 min for login). |

---

## 16. Known issues and limitations

- `products.user_id` has **no foreign key** in the live schema, so a product can reference a
  missing user. One orphan row exists (`products.id = 28` → `user_id = 53`).
- `database/seed.sql` is incompatible with the live schema and must not be imported.
- Borrow request creation is not rate-limited.
- The unused MVC skeleton and several `.bak` files remain in the tree; they are not executed.
- There is no password reset, email verification, payments, or chat.

---

## 17. Documentation

| Document | Contents |
|---|---|
| [`docs/PROJECT_SPEC.md`](docs/PROJECT_SPEC.md) | Scope, users, features, acceptance criteria |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Actual structure, request flow, services, security |
| [`docs/DATABASE.md`](docs/DATABASE.md) | Live schema, keys, invariants, ER diagram |
| [`docs/PHASES.md`](docs/PHASES.md) | What is complete and what remains |
| [`docs/UI_UX_GUIDELINES.md`](docs/UI_UX_GUIDELINES.md) | Real blue/white design system |
| [`docs/REDESIGN_PLAN.md`](docs/REDESIGN_PLAN.md) | Redesign plan and completion status |
| [`docs/AGENTS.md`](docs/AGENTS.md) | Rules for future contributors/agents |

---

## 18. Credits

Built as a BCA academic project with core PHP, MySQL/MariaDB, Bootstrap 5, and vanilla
JavaScript on XAMPP.

*Borrow what you need. Share what you have.*
