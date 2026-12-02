# BorrowBox — Development Phases

> Status of the project by phase. "Complete" means the feature is present in the running code
> and usable. "Backlog" means it is not built. The migration filenames in `database/migrations/`
> are used as the historical reference.

---

## 1. Status summary

| Phase | Theme | Status |
|---|---|---|
| 1 | Foundation, database, auth | Complete |
| 2 | Profiles and sessions | Complete |
| 3 | Product catalog (CRUD + images) | Complete |
| 4 | Catalog discovery (filters, categories, areas) | Complete |
| 5 | Visual redesign (blue/white) | Complete |
| 6 | Borrow requests and lifecycle | Complete |
| 7 | Reviews and ratings | Complete |
| 8 | Reports and moderation | Complete |
| 9 | Admin console (users, reports, logs) | Complete |
| 10 | Security hardening and documentation | Complete |
| 11 | Forgot password (reset link) | Complete |
| 12 | Backlog / future work | Not started |

```mermaid
flowchart LR
    P1[1 Foundation] --> P2[2 Profiles] --> P3[3 Catalog] --> P4[4 Discovery]
    P4 --> P5[5 Redesign] --> P6[6 Borrow] --> P7[7 Reviews]
    P7 --> P8[8 Reports] --> P9[9 Admin] --> P10[10 Hardening/Docs]
    P10 --> P11[11 Forgot password] --> P12[12 Backlog]
    style P1 fill:#eaf3fe,stroke:#0878e8
    style P2 fill:#eaf3fe,stroke:#0878e8
    style P3 fill:#eaf3fe,stroke:#0878e8
    style P4 fill:#eaf3fe,stroke:#0878e8
    style P5 fill:#eaf3fe,stroke:#0878e8
    style P6 fill:#eaf3fe,stroke:#0878e8
    style P7 fill:#eaf3fe,stroke:#0878e8
    style P8 fill:#eaf3fe,stroke:#0878e8
    style P9 fill:#eaf3fe,stroke:#0878e8
    style P10 fill:#eaf3fe,stroke:#0878e8
    style P11 fill:#eaf3fe,stroke:#0878e8
    style P12 fill:#f5f8fc,stroke:#667085
```

---

## 2. Phase 1 — Foundation, database, auth (complete)

- XAMPP project layout served from the project root.
- `db.php` with `mysqli` + `PDO` connection to `borrowbox`.
- `users` table with role and status.
- Registration (`regi.php` / `save.php`), login (`login.php` / `cheak.php`), logout.
- Password hashing and verification.
- Secure session bootstrap and CSRF helpers.
- Base helpers and constants in `functions.php`.

---

## 3. Phase 2 — Profiles and sessions (complete)

- `profile.php` to update name, phone, and location.
- Password change with current-password confirmation.
- Session regeneration after login and password change.
- Blocked-account handling.

---

## 4. Phase 3 — Product catalog (complete)

- `products` table with owner, category, condition, price, description, availability, location,
  image, publish flag, and moderation fields.
- Add (`product_add.php` / `Product_save.php`).
- Edit (`product_edit.php` / `Product_update.php`).
- Delete (`product_delete.php`).
- Publish/unpublish (`product_publish.php`).
- Image upload validation and random file names.
- "My Products" list (`product_list.php`).

---

## 5. Phase 4 — Catalog discovery (complete)

- Public Browse (`browse.php`) with keyword, category, area, availability, and price filters.
- Sorting and pagination.
- Categories and areas page (`categories.php`).
- AJAX search suggestions (`search_suggestions.php` + `js/script.js`).
- Product detail (`product_view.php`) with owner and related items.
- `database/migrations/2026_11_19_phase4_catalog.sql` applied.

---

## 6. Phase 5 — Visual redesign (complete)

- Blue/white design system in `css/style.css` (`--bb-primary: #0878e8`).
- Shared navigation and footer.
- Consistent product cards, chips, page headers, empty states, segmented filters.
- Admin console shell with sidebar.
- Responsive behaviour and focus styles.

See `docs/UI_UX_GUIDELINES.md` and `docs/REDESIGN_PLAN.md`.

---

## 7. Phase 6 — Borrow requests (complete)

- `borrow_requests` table with lifecycle columns and generated-column unique indexes.
- `BorrowRequest` model and `BorrowRequestService`.
- `process_request.php` for create/accept/reject/cancel/complete.
- `borrow_requests.php` for My Requests and Incoming Requests.
- Product availability follows accept/cancel/complete.
- Transactions with `SELECT … FOR UPDATE`.
- Migrations `2026_11_21_phase6_borrow_requests.sql` and
  `2026_11_22_phase6_rebuild_borrow_requests.sql` applied.

```mermaid
stateDiagram-v2
    [*] --> Pending: create
    Pending --> Accepted: accept
    Pending --> Rejected: reject
    Pending --> Cancelled: cancel
    Accepted --> Completed: complete
    Accepted --> Cancelled: cancel
    Rejected --> [*]
    Cancelled --> [*]
    Completed --> [*]
```

---

## 8. Phase 7 — Reviews and ratings (complete)

- `reviews` table with rating, comment, status, and moderation fields.
- `Review` model, `ReviewValidator`, `ReviewService`.
- `process_review.php` handler.
- Review form and list on `product_view.php`.
- Rating recalculation for products and users.
- Migration `2026_11_22_phase7_reviews.sql` applied.

---

## 9. Phase 8 — Reports and moderation (complete)

- `reports` table with target type, reason, status, and resolution fields.
- `Report` model, `ReportValidator`, `ReportService`.
- Report forms on products, users, and reviews; `process_report.php` handler.
- `ModerationService` with warn/block/unblock, hide/remove/restore, resolve/dismiss.
- `admin_activity_logs` audit table.
- Migration `2026_11_22_phase8_reports.sql` applied.

---

## 10. Phase 9 — Admin console (complete)

- Separate admin login (`admin_login.php` / `admin_cheak.php`).
- Admin user management (`admin_users.php`) with status filter, pagination, block/unblock.
- Admin report management (`admin_reports.php`) with status filter and pagination.
- `process_moderation.php` handler.
- CLI admin promotion (`database/bootstrap_admin.php`).
- Admin activity logging.

---

## 11. Phase 10 — Security hardening and documentation (complete)

- CSRF on all state-changing forms.
- PDO prepared statements throughout.
- Output escaping with `e()`.
- File-based rate limiting for login, admin login, signup, product, review, and report creation.
- Upload validation and execution blocking.
- `.htaccess` protection for `uploads/`, `storage/`, and `database/`.
- This documentation set rewritten to match the running app.

---

## 12. Phase 11 — Forgot password (complete)

- `forgot_password.php` / `reset_password.php` for the request and reset steps.
- `password_resets` table stores SHA-256 token hashes with a 60-minute expiry.
- Single-use tokens; a new request invalidates older unused tokens.
- Generic responses avoid revealing whether an email is registered.
- Rate limited per IP and per email; CSRF-protected; session ID regenerated after reset.
- Dev mail sink writes links to `storage/password_resets/mail.log`; swap in SMTP for production.

---

## 13. Phase 12 — Backlog / future work (not started)

These are **not implemented**. They require explicit approval before work begins.

| Item | Notes |
|---|---|
| Borrow request rate limiting | Known gap in `process_request.php` |
| Add FK on `products.user_id` | Fix data integrity; clean orphan product 28 |
| Replace outdated `database/seed.sql` | Or delete it to avoid confusion |
| Password reset / email verification | Password reset is done; email verification is still not implemented |
| Notifications | In-app or email |
| Multi-image gallery | Would need a new table |
| Category/settings management UI | Categories are constants today |
| Search improvements | Full-text or ranking |
| Admin dashboard analytics | Counts/charts beyond current stat cards |
| Remove unused MVC skeleton and `.bak` files | Housekeeping only |
| Automated tests | PHPUnit or a small PHP runner |

---

## 14. Working agreement for future phases

1. Do not describe the unused MVC skeleton as active.
2. Do not import `database/seed.sql`.
3. Keep the borrow lifecycle and moderation rules transactional.
4. Preserve CSRF, ownership checks, and output escaping.
5. Update the relevant docs in the same change as the code.
