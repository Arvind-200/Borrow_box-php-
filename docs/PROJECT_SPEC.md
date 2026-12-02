# BorrowBox — Project Specification

> Scope of the **implemented** BorrowBox application. Anything listed under "Out of scope" is
> intentionally not built. This document is the requirements reference for the college project
> report and for future maintenance.

---

## 1. Project summary

BorrowBox is a local, peer-to-peer **item borrowing and lending marketplace**. People list items
they own, browse items near them, request to borrow them for a date range, and review each other
after a completed borrow. Administrators moderate users, listings, reviews, and reports.

- **Platform:** web application (responsive).
- **Stack:** core PHP 8.1+, MySQL/MariaDB, Bootstrap 5, vanilla JavaScript, XAMPP.
- **Audience:** local community members and a platform administrator.

---

## 2. Problem statement

People often need an item for a short time (a drill, a tent, a textbook) but cannot justify
buying it. Others own such items and would be willing to lend them. BorrowBox provides a simple,
trust-oriented way to connect these two groups within a local area, with clear listings, borrow
requests, and post-borrow reviews.

---

## 3. Goals

1. Let a user list an item with a clear description, price, condition, location, and photo.
2. Let a user find items by search, category, area, availability, and price.
3. Let a borrower request an item for specific dates and let the owner accept or reject.
4. Track the borrow lifecycle from request to return.
5. Build trust through ratings and reviews after completed borrows.
6. Give administrators tools to block users and moderate listings, reviews, and reports.

### Non-goals

- Handling money inside the platform.
- Real-time chat or messaging.
- Maps, distance, or geolocation.
- Identity verification or background checks.

---

## 4. Users and roles

| Role | Description | Capabilities |
|---|---|---|
| Guest | Not logged in | Browse, search, view products and reviews, register, log in |
| User | Logged-in community member | Everything a guest can do, plus list items, borrow, review, report, manage profile |
| Admin | Moderator | Admin console: user management, report management, moderation actions |

Users can both **borrow** and **lend**; there is no separate lender account type.

Account states: `active` (normal) and `blocked` (cannot log in / guarded pages redirect).

---

## 5. Functional requirements (implemented)

### 5.1 Accounts and authentication

- FR-A1: A visitor can register with name, email, password (8–128 chars), optional phone and
  location.
- FR-A2: Email must be unique and valid.
- FR-A3: A user can log in with email + password.
- FR-A4: Blocked accounts cannot log in.
- FR-A5: A user can log out.
- FR-A6: A user can update name, phone, and location.
- FR-A7: A user can change password by confirming the current password.
- FR-A8: An existing account can be promoted to admin from the CLI.
- FR-A9: A user can request a single-use, 60-minute password reset link by email and set a new
  password from that link. Locally the link is written to a dev mail log.

### 5.2 Listings

- FR-L1: A user can add a product with name, category, condition, description, availability,
  location, optional daily price, and one image.
- FR-L2: Categories are `Tools`, `Electronics`, `Books`, `Sports`, `Other`.
- FR-L3: Conditions are `New`, `Like New`, `Good`, `Used`.
- FR-L4: Availability is `Available` or `Not Available`.
- FR-L5: A user can edit or delete only their own listings.
- FR-L6: A user can publish or unpublish their own listings.
- FR-L7: "My Products" can be filtered to All / Published / Drafts.
- FR-L8: Images must be JPG, PNG, GIF, or WebP and at most 5 MB.

### 5.3 Discovery

- FR-D1: The home page shows the newest public listings and category shortcuts.
- FR-D2: Browse supports keyword search over name, description, and category.
- FR-D3: Browse supports filters for category, area, availability, and min/max price.
- FR-D4: Browse supports sorting by recommended, price ascending, price descending, and newest.
- FR-D5: Browse paginates results (12 per page).
- FR-D6: The categories page lists categories and areas with product counts.
- FR-D7: Search inputs show AJAX suggestions after 2 characters.
- FR-D8: Product detail shows image, price, condition, location, owner, ratings, reviews, and
  related items.

### 5.4 Borrowing

- FR-B1: A logged-in user can request a published, active, available product they do not own.
- FR-B2: A request has a start date, end date, and optional message (≤ 500 chars).
- FR-B3: End date cannot be before start date.
- FR-B4: A borrower can have only one Pending request per product.
- FR-B5: A product can have only one Accepted request.
- FR-B6: The owner can accept or reject a Pending request.
- FR-B7: Accepting a request sets the product to `Not Available`.
- FR-B8: The borrower can cancel a Pending or Accepted request.
- FR-B9: The owner can mark an Accepted borrow as completed/returned.
- FR-B10: Cancelling an Accepted request or completing it sets the product back to `Available`.
- FR-B11: Users can view "My Requests" and "Incoming Requests" with status filters.

### 5.5 Reviews and ratings

- FR-R1: Only the borrower of a Completed request can review it.
- FR-R2: A review has a rating (1–5) and an optional comment (≤ 1000 chars).
- FR-R3: Only one review per borrow request per reviewer.
- FR-R4: Product and owner rating averages/counts are recalculated from visible reviews.
- FR-R5: Public pages show ratings only when a review count is greater than zero.
- FR-R6: Admins can hide, remove, or restore reviews; ratings are recalculated accordingly.

### 5.6 Reports and moderation

- FR-M1: A logged-in user can report a product, a user, or a review.
- FR-M2: A user cannot report their own content.
- FR-M3: A user can have only one Open report per target.
- FR-M4: Report reasons are the seven documented enum values.
- FR-M5: Admins can resolve a report with an action or dismiss it.
- FR-M6: Admins can warn, block, and unblock users.
- FR-M7: Admins can hide, remove, and restore products and reviews.
- FR-M8: Moderation actions are recorded in `admin_activity_logs`.
- FR-M9: Admins can filter users by status and reports by status, with pagination.

---

## 6. Non-functional requirements

| Area | Requirement |
|---|---|
| Security | Hashed passwords, PDO prepared statements, CSRF on state changes, output escaping |
| Session | HttpOnly, SameSite=Lax, strict mode, regeneration on login/password change |
| Authorisation | Server-side role/status/ownership checks; never trust client ids |
| Uploads | MIME + size validation, random names, execution blocked |
| Rate limiting | Login, admin login, signup, password reset requests, product creation, review creation, report creation |
| Privacy | No secrets, hashes, or personal data exposed publicly |
| Usability | Responsive at 360/390/768/1024/1440 px; clear empty and error states |
| Accessibility | Semantic landmarks, labelled forms, visible focus, status not by colour alone |
| Performance | Indexed filters; pagination on lists; prepared queries |
| Reliability | Transactions and row locks for lifecycle and moderation changes |
| Maintainability | Shared helpers, documented schema, consistent status enums |

---

## 7. User flows

### 7.1 Register → log in → browse → request

```mermaid
flowchart LR
    A[Register] --> B[Login]
    B --> C[Browse or search]
    C --> D[Open product]
    D --> E[Choose dates + message]
    E --> F[Submit request]
    F --> G[Track in My Requests]
```

### 7.2 Owner accepts → completes

```mermaid
flowchart LR
    A[Incoming request] --> B{Accept?}
    B -- No --> C[Reject]
    B -- Yes --> D[Product Not Available]
    D --> E[Borrow happens offline]
    E --> F[Mark returned]
    F --> G[Product Available]
    G --> H[Borrower reviews]
```

### 7.3 Report → moderate

```mermaid
flowchart LR
    A[User reports content] --> B[Report Open]
    B --> C[Admin reviews]
    C --> D{Decision}
    D -- Resolve --> E[Apply action + log]
    D -- Dismiss --> F[Close as Dismissed]
```

---

## 8. Borrow request state model

```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Accepted: owner accepts
    Pending --> Rejected: owner rejects
    Pending --> Cancelled: borrower cancels
    Accepted --> Completed: owner completes
    Accepted --> Cancelled: borrower cancels
    Rejected --> [*]
    Cancelled --> [*]
    Completed --> [*]
```

| Transition | Actor | Side effect |
|---|---|---|
| create | Borrower | Insert `Pending` |
| accept | Owner | `Accepted`, product `Not Available` |
| reject | Owner | `Rejected` |
| cancel (Pending) | Borrower | `Cancelled` |
| cancel (Accepted) | Borrower | `Cancelled`, product `Available` |
| complete | Owner | `Completed`, product `Available` |

---

## 9. Out of scope (not implemented)

- Online payments, deposits, refunds, escrow.
- Chat, notifications, email sending.
- Maps, geolocation, distance-based search.
- KYC, identity or document verification.
- Email verification (password reset is implemented with a local dev mail log).
- Wishlist/favourites.
- Multi-image galleries.
- Category management UI (categories are fixed constants).
- Platform settings UI.
- Real-time updates or WebSockets.
- Borrow request rate limiting (known gap).

---

## 10. Acceptance criteria (summary)

A reviewer should be able to confirm:

1. A new user can register, log in, and log out.
2. A user can add a product with an image and see it on Browse when published.
3. Search, category, area, availability, price, and sort filters change the results correctly.
4. A second user can request a product for valid dates; invalid dates are rejected.
5. The owner can accept, reject, and complete requests; product availability follows the state.
6. A borrower can cancel pending/accepted requests.
7. A completed borrow allows exactly one review from the borrower.
8. Ratings update after reviews are added, hidden, removed, or restored.
9. Users can report products/users/reviews; duplicate open reports are rejected.
10. An admin can block/unblock users and resolve/dismiss reports.
11. Blocked users cannot log in.
12. State-changing endpoints reject missing/invalid CSRF tokens.
13. The UI has no horizontal overflow at the target widths and shows clear empty states.

---

## 11. Constraints and assumptions

- Runs on XAMPP; database is `borrowbox`.
- Setup uses `database/exisit_borrowbox.sql`, not `database/seed.sql`.
- No Composer, `.env`, or build tooling.
- Admins are created via `database/bootstrap_admin.php`.
- Payment and hand-over happen offline between users.
