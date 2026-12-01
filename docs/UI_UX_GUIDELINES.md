# BorrowBox — UI/UX Guidelines

> This document describes the **actual visual system in `css/style.css`**: a **blue-and-white**
> marketplace theme built on Bootstrap 5.3. The earlier terracotta/clay + teal + marigold +
> Fraunces guidance is **outdated** and is not used. `css/style.css` still contains a legacy
> `--clay-*` / `--teal-*` token block, but almost nothing references it; do not use those tokens
> for new work.

---

## 1. Design principles

1. **Clear and trustworthy** — blue signals the brand and primary actions; white surfaces keep
   content readable.
2. **Consistent** — every page uses the same navbar, footer, buttons, cards, chips, and empty
   states.
3. **Content first** — the product photo, name, price, availability, and location are the focus.
4. **Honest** — show ratings only when a real review count exists; never invent counts or claims.
5. **Accessible** — visible focus, labelled controls, semantic landmarks, AA contrast.
6. **Responsive** — usable from 360 px to desktop without horizontal overflow.

---

## 2. Colour system

All colours come from CSS variables in `css/style.css`.

### Brand and neutrals

| Token | Value | Use |
|---|---|---|
| `--bb-primary` | `#0878e8` | Brand, primary buttons, links, active nav |
| `--bb-primary-dark` | `#0664c4` | Hover/active, admin sidebar gradient end |
| `--bb-primary-soft` | `#eaf3fe` | Soft fills, active nav background, borrow panel |
| `--bb-primary-border` | `#b8d6f8` | Borders on tinted surfaces |
| `--bb-white` | `#ffffff` | Cards, navbar, footer surface |
| `--bb-text` | `#1f2937` | Body text |
| `--bb-text-strong` | `#111827` | Headings |
| `--bb-muted` | `#667085` | Secondary text |
| `--bb-border` | `#dde5ee` | Hairlines and card borders |
| `--bb-surface-muted` | `#f5f8fc` | Subtle panels, table headers |
| `--bb-page-bg` | `#f7f9fc` | Page background |

### Semantic

| Token | Value | Use |
|---|---|---|
| `--bb-success` | `#198754` | Success, available, accepted |
| `--bb-danger` | `#b42318` | Errors, destructive actions, blocked |
| `--bb-warning` | `#b7791f` | Warnings |
| `--bb-info` | `#0866c6` | Informational |

### Status chip colours

| Meaning | Background | Text |
|---|---|---|
| Available | `#d1e7dd` | `#0f5132` |
| Muted / unavailable | `#eef0f3` | muted |
| Category | `--bb-primary-soft` | `--bb-primary-dark` |

Never rely on colour alone: pair a status colour with text (and an icon/badge where useful).

---

## 3. Typography

- **Family:** system UI stack —
  `-apple-system, "Segoe UI", Roboto, sans-serif` (set on `body`).
- **Headings:** same stack, `--bb-text-strong`, slightly tight letter-spacing (`-0.02em`).
- **Body:** `--bb-text`, `line-height: 1.6`.
- **Links:** `--bb-primary`, subtle underline, hover `--bb-primary-dark`.
- **Numerals:** use Bootstrap/utility classes where alignment matters (prices, counts).
- Do not introduce external fonts or the old Fraunces/Manrope system.

Suggested scale (Bootstrap-based):

| Role | Size |
|---|---|
| Hero title | `clamp(2rem, 10vw, 2.8rem)` on small screens; larger on desktop |
| Page title (`h1`) | ~1.75–2rem |
| Section title (`h2`) | ~1.35–1.5rem |
| Card title (`h3`) | ~1.05–1.15rem |
| Body | 1rem |
| Small/meta | 0.875rem |
| Caption/uppercase kicker | 0.75–0.8rem, uppercase, tracked |

---

## 4. Spacing, radius, shadows

- Use Bootstrap spacing utilities (`g-3`, `g-4`, `mb-4`, `p-4`, `mt-5`) plus the shared
  component classes. Avoid one-off inline spacing.
- Page container: Bootstrap `.container`.
- **Radius:** `--bb-radius: 15px` for cards/panels; `--bb-radius-sm: 10px` for buttons/inputs.
- **Shadow:** `--bb-shadow: 0 5px 15px rgba(15,23,42,.08)`;
  hover `--bb-shadow-hover: 0 10px 22px rgba(15,23,42,.12)`.
- **Transition:** `--bb-transition: 0.2s ease`.

---

## 5. Navigation

### Public/user navbar (`header.php`)

- White background, bottom border, subtle shadow (`.bb-navbar`).
- Brand "BorrowBox" in primary blue, bold.
- Center links: Home, Browse, Categories; plus My Products and My Requests when logged in;
  Admin Console for admins.
- Right side: "Welcome, {name}", Profile, Logout when logged in; Login + Sign Up otherwise.
- Active link uses primary text on `--bb-primary-soft` background.
- Collapses via Bootstrap's `navbar-toggler` below `lg` (992 px).

### Footer (`render_footer()`)

- White surface with top border and a blue wave divider.
- Three columns: brand + tagline, role-based CTA (List an Item / Join BorrowBox), About.
- Bottom line with copyright year.

### Admin shell (`render_admin_shell_start/end()`)

- Left sidebar with a blue gradient (`--bb-primary` → `--bb-primary-dark`).
- Brand mark "BB", nav links (Users, Reports, View site), signed-in admin, logout.
- Main area with a top bar and content region.
- On small screens the sidebar becomes a horizontal wrapped bar.

---

## 6. Buttons

| Variant | Class | Use |
|---|---|---|
| Primary | `.btn.btn-primary` | Main action (Search, Save, Request, Apply) |
| Outline primary | `.btn.btn-outline-primary` | Secondary actions |
| Outline secondary | `.btn.btn-outline-secondary` | Neutral/cancel |
| Outline danger | `.btn.btn-outline-danger` | Destructive (Delete, Report submit) |
| Danger | `.btn.btn-danger` | Admin block |
| Success | `.btn.btn-success` | Admin unblock |
| Link | `.btn.btn-link` | Inline row actions |

- Radius `--bb-radius-sm`; font weight 600; active state translates down 1 px.
- Focus-visible shows a blue outline/ring.
- Use `.btn-sm` in tables and toolbars, `.btn-lg` in hero/CTA areas.
- Do not use `btn-dark` for new actions (it is mapped to primary for legacy reasons).

---

## 7. Forms

- Labels above fields, always visible (no placeholder-only labels).
- Inputs/selects use Bootstrap `.form-control` / `.form-select`; textareas use `.form-control`.
- Use `.form-text` for hints (password length, image rules).
- Required fields use the `required` attribute.
- Validation errors are shown in an `.alert.alert-danger` at the top of the form, and old input
  is re-populated where supported.
- File upload uses `accept="image/jpeg,image/png,image/gif,image/webp"` and a live preview via
  `data-image-preview-input` / `[data-image-preview]`.
- Destructive submit buttons use `onsubmit="return confirm(...)"` on the form.

---

## 8. Core components

### 8.1 Page header (`.bb-page-header`)

Title + short subtitle on the left, one primary/secondary action on the right. Used on Browse,
Categories, My Products, Requests, Profile, Add/Edit Product, Admin pages.

### 8.2 Product card (`render_product_card()`)

Structure: media area with image and availability chip → category/condition chips → title →
optional rating → location → price footer. Uniform height, hover lift, keyboard focus.

- Media uses the uploaded image or a "No Image" placeholder.
- Availability chip: green for `Available`, muted otherwise.
- Price uses `product_price_label()` (`Rs. X.XX / day` or `Price not set`).
- Rating appears only when `review_count > 0`.
- Card is a link to `product_view.php?id=...`.

### 8.3 Chips (`.bb-chip`)

Small rounded pills for category, condition, availability, location, and active filters.

### 8.4 Filter panel (`.bb-filter-panel`) and results bar (`.bb-results-bar`)

- Browse filters sit in a card with labelled controls and Apply/Reset.
- Results bar shows "Showing X–Y of N" and removable filter chips with "Clear All".

### 8.5 Segmented filters (`.bb-segmented`)

Row of outline buttons for switching lists: My/Incoming requests, All/Pending/…, All/Published/
Drafts. The active option uses the primary style.

### 8.6 Product detail panels

- `.bb-info-panel` — right-hand information card.
- `.bb-detail-price`, `.bb-detail-facts` — price and fact chips.
- `.bb-borrow-panel` — highlighted blue panel containing the borrow form or current request
  state. Contextual states: owner → "Manage My Products"; can borrow → date form; pending/
  accepted/completed → status alert + cancel when allowed; guest → login prompt; unavailable →
  message.

### 8.7 Reviews (`.bb-review-list`, `.bb-review-card`)

List of cards with reviewer name, star display, date, comment, and a report form. A rating
summary and review form appear when applicable. Pagination uses Bootstrap pagination.

### 8.8 Requests table (`.bb-request-table`)

Striped, responsive table with product, borrower (incoming), status badge, dates, requested time,
and contextual actions (Cancel / Accept / Reject / Mark returned / Leave review). Wrapped in
`.table-responsive` for small screens.

### 8.9 Admin components

- `.bb-stat-grid` + `.bb-stat-card` — KPI cards with a coloured top border.
- `.bb-admin-table` — clean table with muted header and hover rows.
- `.bb-filter-panel` — GET filter forms.
- `.bb-modal` — confirmation/status modal with backdrop, icon, message, and OK button; closes on
  Escape or backdrop click and restores focus.

### 8.10 Empty states (`.bb-empty-state`) and skip link (`.bb-skip-link`)

- Empty states: short heading, one sentence, one clear action.
- Skip link is hidden until focused and jumps to `#main-content`.

---

## 9. Page layout patterns

| Page | Layout |
|---|---|
| Home | Hero (copy + search + CTAs, steps card) → category grid → latest product grid → CTA band → footer |
| Browse | Page header → filter panel → results bar + chips → 4/3/2/1-column product grid → pagination |
| Categories | Category grid → area grid |
| Product detail | Breadcrumb → two columns (image / info + borrow + report) → reviews → related products |
| Auth | Centered card (`.login-card` / `.register-card`) with blue primary button |
| Profile | Page header → account meta + details form → password form |
| My Products | Page header + Add button → segmented filter → card grid with status badges and actions |
| Requests | Page header → list segmented + status segmented → table/cards → pagination |
| Admin | Sidebar shell → page header → stat cards → filter panel → table → pagination |

---

## 10. Responsive behaviour

Bootstrap breakpoints: `sm 576`, `md 768`, `lg 992`, `xl 1200`, `xxl 1400`.

- Product grids: `col-6 col-md-4 col-lg-3`.
- Footer: three columns on desktop, single column below `sm`.
- Navbar collapses below `lg`; the admin sidebar wraps horizontally on small screens.
- Tables use `.table-responsive` (or `.bb-request-table`) to scroll rather than clip.
- Forms stack to one column on small screens.
- No page-level horizontal overflow at 360, 390, 768, 1024, or 1440 px.

---

## 11. Accessibility

- One `h1` per page and ordered headings.
- Semantic `header`, `nav`, `main`, `footer`; `main` has `id="main-content"` and pages include a
  skip link.
- All inputs have persistent `<label>`s; hints use `.form-text`.
- Visible focus via
  `:where(a, button, input, select, textarea, .btn, .nav-link, .page-link, .navbar-toggler):focus-visible`
  (`outline: 3px solid rgba(8,120,232,.45)`).
- Status is conveyed by text as well as colour.
- Images have meaningful `alt` text; decorative icons use `aria-hidden="true"`.
- Icons inside links/buttons that are purely decorative are hidden from assistive tech.
- Respect reduced motion where animations are added.

---

## 12. Do and don't

**Do**

- Reuse `--bb-*` tokens and shared classes (`.bb-*`, `.home-*`).
- Keep primary actions blue and destructive actions red.
- Keep cards, chips, and spacing consistent across pages.
- Show empty states with a next action.
- Keep copy honest and specific.

**Don't**

- Don't use the legacy `--clay-*`, `--teal-*`, `--marigold-*`, `--ink-*`, `--sand-*` tokens.
- Don't introduce external fonts or a second design system.
- Don't add one-off inline styles that fight `css/style.css`.
- Don't show ratings, counts, distances, or badges that are not real.
- Don't leave dead controls (e.g. a heart/save button with no feature behind it).
