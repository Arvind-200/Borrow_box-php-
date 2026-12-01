# BorrowBox — Website Layout Redesign Plan

> **Status: implemented.** The redesign described here has been applied to the running
> application. This document is kept as a record of the audit, the decisions, and the remaining
> polish items. It no longer describes a "planning only" state.
>
> **Theme in use:** primary blue `#0878e8` + white + neutral greys, built on Bootstrap 5.3 with
> `css/style.css`. The clay/terracotta/teal/marigold palette from the old UI guidelines is not
> used.

---

## 1. Original audit (for the record)

The app was originally built page-by-page, with each page copying its own `<head>`, navigation,
and styles. The audit found:

| # | Problem | Status now |
|---|---|---|
| 1 | Auth/admin pages did not load `css/style.css` | Fixed — all pages load it |
| 2 | Login/register/profile used conflicting colours | Fixed — blue primary everywhere |
| 3 | Navbar missing "My Products" / "My Requests" | Fixed — links added for logged-in users |
| 4 | Product cards inconsistent and cluttered | Fixed — shared `render_product_card()` |
| 5 | Inconsistent spacing/widths | Fixed — shared grids and helpers |
| 6 | Inline CSS redefined product cards | Fixed — global card styles |
| 7 | Inconsistent action colours | Fixed — primary/outline/danger conventions |
| 8 | No footer | Fixed — `render_footer()` on pages |
| 9 | Admin pages used a different dark navbar | Fixed — admin console shell |
| 10 | Dead "admin_dashboard.php" link | Fixed — console uses existing pages |
| 11 | Stray `</button>` markup | Fixed |
| 12 | Empty states written inconsistently | Fixed — `.bb-empty-state` |

Additional fix beyond the original layout scope:

- The admin **Resolve / Dismiss** report buttons now post `action=resolve_report` /
  `action=dismiss_report` and are handled by `process_moderation.php` via `ModerationService`.
  The old "no JS handler" bug no longer applies.

---

## 2. What was implemented

### 2.1 Shared shell and foundation

- One shared `<head>` pattern loading Bootstrap 5.3 (CDN) + `css/style.css`.
- Shared `header.php` navigation with active state.
- Shared `render_footer()` with brand, role-based CTA, and about column.
- Shared admin shell (`render_admin_shell_start/end`) with sidebar and top bar.
- Reusable helpers in `css/style.css`: `.bb-page-header`, `.bb-empty-state`, `.bb-chip`,
  `.bb-filter-panel`, `.bb-results-bar`, `.bb-segmented`, `.bb-stat-grid`, `.bb-modal`, etc.

### 2.2 Public pages

- **Home:** hero with search, steps card, category grid with real counts, latest products,
  CTA band, footer.
- **Browse:** filter panel (search, category, area, availability, min/max price, sort), results
  bar with active chips, responsive product grid, pagination.
- **Categories:** category grid and area grid with counts.
- **Product detail:** breadcrumb, image/info two-column layout, fact chips, owner, ratings,
  borrow panel, report forms, review section, related products.

### 2.3 Account pages

- **Login / Register:** centered cards, blue primary buttons, global stylesheet.
- **Profile:** account meta, details form, password form.
- **My Products:** header + Add button, segmented filter, manage cards with status badges and
  Edit / Publish / Delete actions.
- **Add / Edit Product:** shared `_product_form.php` with grouped fields, `form-select`, image
  preview, publish checkbox.
- **Requests:** My/Incoming segmented control, status segmented control, responsive table,
  contextual actions, pagination, empty state.

### 2.4 Admin pages

- Consistent admin shell with blue gradient sidebar.
- Stat cards for users and reports.
- Filter panels and paginated tables.
- Block/unblock and resolve/dismiss actions wired to `process_moderation.php`.
- Status modal for flash feedback on user actions.

### 2.5 Responsive and accessibility

- Product grids `col-6 col-md-4 col-lg-3`.
- Responsive tables via `.table-responsive` / `.bb-request-table`.
- Skip link and `#main-content` on key pages.
- Visible focus styles.
- Labelled form controls and `aria-label`s on icon-only or ambiguous controls.

---

## 3. Design decisions

| Decision | Reason |
|---|---|
| Blue `#0878e8` primary + white surfaces | Clear, familiar marketplace trust signal |
| Bootstrap 5.3 base + custom CSS variables | Fast, consistent, easy for a college project |
| System font stack | No external font dependency or FOUT |
| One product card helper | Even heights and consistent metadata |
| Segmented filters instead of sidebars | Works better on mobile and matches the table/card layouts |
| Admin shell separate from public navbar | Clear context switch, still on-brand |

---

## 4. Protected behaviour (unchanged by the redesign)

- Form `action`, `method`, `name`, `id`, `required`, `maxlength`, hidden inputs, `csrf_field()`.
- Queries, sessions, auth guards, ownership checks, rate limits, redirects.
- Borrow lifecycle, reviews, reports, moderation logic.
- JS hooks: `data-suggestions`, `position-relative` + `list-group suggestion-menu`,
  `data-image-preview-input`, `[data-image-preview]`, `.d-none`, `onsubmit="return confirm(...)"`.
- URLs: `product_view.php?id=`, `browse.php?...`, `borrow_requests.php?list=...`.

---

## 5. Verification performed

- `php -l` on all PHP files.
- Visual checks at 360, 390, 768, 1024, and 1440 px.
- Keyboard pass on navigation, filters, forms, and pagination.
- Flow checks as guest, user, and admin:
  - register → login → profile update/password change,
  - add → edit → publish/unpublish → delete,
  - create request → accept/reject/cancel → complete → review,
  - report → admin resolve/dismiss → block/unblock.
- Regression checks: search suggestions, image preview, CSRF rejection, same endpoints.

---

## 6. Remaining polish / backlog

These are optional improvements, not blockers:

- Replace the outdated `database/seed.sql` or delete it.
- Add rate limiting to borrow request creation.
- Add a foreign key on `products.user_id` and clean the orphan product row.
- Remove unused MVC skeleton and `.bak` files.
- Consider a dark-mode or high-contrast theme only if requested.
- Add automated tests for services and validators.
