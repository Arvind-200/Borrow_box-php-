# BorrowBox — Database

> This document reflects the **live `borrowbox` database** as inspected from the running
> MariaDB instance (`SHOW CREATE TABLE`). It replaces the earlier aspirational schema that
> described `categories`, `tags`, `product_images`, `product_tags`, and `platform_settings`.

---

## 1. Database basics

| Item | Value |
|---|---|
| Database name | `borrowbox` |
| Server | MariaDB 10.4.32 (MySQL 8 compatible) |
| Engine | InnoDB |
| Character set | `utf8mb4` |
| Collation | `utf8mb4_general_ci` |
| Connection | `db.php` — `localhost`, user `root`, empty password (XAMPP default) |

### Authoritative setup file

- **Import `database/exisit_borrowbox.sql`** (a phpMyAdmin dump of the working schema with a
  small set of sample rows).
- **Do not import `database/seed.sql`.** It is an outdated draft that targets tables and columns
  that do not exist in the live schema.
- `database/migrations/` contains incremental SQL used during development
  (`phase4_catalog`, `phase6_borrow_requests`, `phase6_rebuild_borrow_requests`,
  `phase7_reviews`, `phase8_reports`). They are reference material, not a from-scratch installer.

---

## 2. Tables at a glance

| Table | Rows (sample dump) | Purpose |
|---|---|---|
| `users` | 4 | Accounts and roles |
| `products` | 5 | Listings |
| `borrow_requests` | 0 | Borrow requests and lifecycle |
| `reviews` | 0 | Completed-borrow reviews |
| `reports` | 0 | Reports on products/users/reviews |
| `admin_activity_logs` | 0 | Moderation audit trail |
| `password_resets` | 0 | Hashed, single-use password reset tokens |

---

## 3. Entity-relationship diagram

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
    users ||--o{ password_resets : "requests (user_id)"

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password
        varchar phone
        varchar location
        enum role
        enum status
        timestamp created_at
        decimal rating_average
        int review_count
        int warning_count
        datetime last_warned_at
    }
    products {
        int id PK
        int user_id
        varchar product_name
        varchar category
        varchar product_condition
        decimal rent_per_day
        text description
        varchar availability
        varchar location
        timestamp created_at
        varchar image
        tinyint is_published
        enum moderation_status
        decimal rating_average
        int review_count
        varchar moderation_reason
        int moderated_by
        datetime moderated_at
    }
    borrow_requests {
        int id PK
        int product_id FK
        int owner_id FK
        int borrower_id FK
        date start_date
        date end_date
        varchar message
        enum status
        datetime decided_at
        int decided_by FK
        varchar decision_source
        varchar decision_note
        datetime cancelled_at
        int cancelled_by FK
        datetime completed_at
        int completed_by FK
        datetime created_at
        datetime updated_at
    }
    reviews {
        int id PK
        int borrow_request_id FK
        int product_id FK
        int reviewer_id FK
        int reviewee_id FK
        enum reviewer_role
        tinyint rating
        varchar comment
        enum status
        varchar moderation_reason
        int moderated_by
        datetime moderated_at
        datetime created_at
        datetime updated_at
    }
    reports {
        int id PK
        int reporter_id FK
        enum target_type
        int target_id
        enum reason
        varchar description
        enum status
        enum resolution_action
        varchar resolution_note
        int resolved_by FK
        datetime resolved_at
        datetime created_at
        datetime updated_at
    }
    admin_activity_logs {
        int id PK
        int admin_id FK
        varchar action
        varchar target_type
        int target_id
        varchar reason
        json metadata
        datetime created_at
    }
```

> `products.user_id` is drawn as a relationship because the app relies on it, but **there is no
> foreign key** on that column in the live schema. See §10.

---

## 4. `users`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(11)` | no | auto | PK |
| `name` | `varchar(100)` | no | — | Display name |
| `email` | `varchar(150)` | no | — | Unique |
| `password` | `varchar(255)` | no | — | `password_hash()` output |
| `phone` | `varchar(20)` | yes | NULL | Optional |
| `location` | `varchar(150)` | yes | NULL | Optional |
| `role` | `enum('user','admin')` | yes | `'user'` | Authorisation role |
| `status` | `enum('active','blocked')` | yes | `'active'` | Login guard |
| `created_at` | `timestamp` | no | `CURRENT_TIMESTAMP` | |
| `rating_average` | `decimal(3,2)` | no | `0.00` | Recomputed from visible reviews |
| `review_count` | `int unsigned` | no | `0` | Visible reviews received |
| `warning_count` | `smallint unsigned` | no | `0` | Incremented by moderation |
| `last_warned_at` | `datetime` | yes | NULL | Last warning time |

Indexes: `PRIMARY (id)`, `UNIQUE email`.

### `password_resets`

Stores one-time password reset tokens for the forgot-password flow. Only the SHA-256 hash of
the token is stored; the raw token exists only in the reset link.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int unsigned` | no | auto | PK |
| `user_id` | `int(11)` | no | — | FK → `users.id` `ON DELETE CASCADE` |
| `token_hash` | `char(64)` | no | — | SHA-256 hex of the raw token |
| `requested_ip` | `varchar(45)` | yes | NULL | Requesting client IP |
| `expires_at` | `datetime` | no | — | `NOW() + 60 minutes` |
| `used_at` | `datetime` | yes | NULL | Set when consumed or invalidated |
| `created_at` | `timestamp` | no | `CURRENT_TIMESTAMP` | |

Indexes: `PRIMARY (id)`, `UNIQUE token_hash`, `INDEX user_id`, `INDEX expires_at`.
Tokens are single-use and expire after 60 minutes; requesting a new link invalidates older
unused tokens for that user.

---

## 5. `products`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(11)` | no | auto | PK |
| `user_id` | `int(11)` | no | — | Owner (no FK — see §10) |
| `product_name` | `varchar(100)` | no | — | |
| `category` | `varchar(50)` | no | — | One of `Tools`, `Electronics`, `Books`, `Sports`, `Other` |
| `product_condition` | `varchar(50)` | no | — | `New`, `Like New`, `Good`, `Used` |
| `rent_per_day` | `decimal(10,2)` | yes | NULL | Optional daily price |
| `description` | `text` | no | — | Max 5000 chars in the app |
| `availability` | `varchar(30)` | no | — | `Available` / `Not Available` |
| `location` | `varchar(150)` | no | — | Pickup area |
| `created_at` | `timestamp` | no | `CURRENT_TIMESTAMP` | |
| `image` | `varchar(255)` | yes | NULL | File name in `uploads/` |
| `is_published` | `tinyint(1)` | no | `1` | Draft vs published |
| `moderation_status` | `enum('active','hidden','removed')` | no | `'active'` | Public visibility |
| `rating_average` | `decimal(3,2)` | no | `0.00` | Visible reviews |
| `review_count` | `int unsigned` | no | `0` | Visible reviews |
| `moderation_reason` | `varchar(500)` | yes | NULL | |
| `moderated_by` | `int(11)` | yes | NULL | Admin id |
| `moderated_at` | `datetime` | yes | NULL | |

Indexes:

- `PRIMARY (id)`
- `idx_products_category (category)`
- `idx_products_location (location)`
- `idx_products_price (rent_per_day)`
- `idx_products_public (is_published, moderation_status)`

Public visibility rule used everywhere: `is_published = 1 AND moderation_status = 'active'`.

---

## 6. `borrow_requests`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(11)` | no | auto | PK |
| `product_id` | `int(11)` | no | — | FK → `products.id` |
| `owner_id` | `int(11)` | no | — | FK → `users.id` |
| `borrower_id` | `int(11)` | no | — | FK → `users.id` |
| `start_date` | `date` | no | — | |
| `end_date` | `date` | no | — | Must be ≥ `start_date` |
| `message` | `varchar(500)` | yes | NULL | Optional |
| `status` | `enum('Pending','Accepted','Rejected','Cancelled','Completed')` | no | `'Pending'` | Lifecycle |
| `decided_at` | `datetime` | yes | NULL | Accept/reject time |
| `decided_by` | `int(11)` | yes | NULL | FK → `users.id` `ON DELETE SET NULL` |
| `decision_source` | `varchar(50)` | yes | NULL | Reserved |
| `decision_note` | `varchar(500)` | yes | NULL | Reserved |
| `cancelled_at` | `datetime` | yes | NULL | |
| `cancelled_by` | `int(11)` | yes | NULL | FK → `users.id` `ON DELETE SET NULL` |
| `completed_at` | `datetime` | yes | NULL | |
| `completed_by` | `int(11)` | yes | NULL | FK → `users.id` `ON DELETE SET NULL` |
| `created_at` | `datetime` | no | `CURRENT_TIMESTAMP` | |
| `updated_at` | `datetime` | no | `CURRENT_TIMESTAMP ON UPDATE` | |
| `accepted_product_id` | generated `int` | yes | — | `status='Accepted' ? product_id : NULL` (stored) |
| `pending_product_id` | generated `int` | yes | — | `status='Pending' ? product_id : NULL` (stored) |
| `pending_borrower_id` | generated `int` | yes | — | `status='Pending' ? borrower_id : NULL` (stored) |

Indexes and constraints:

- `PRIMARY (id)`
- `UNIQUE uq_one_accepted_per_product (accepted_product_id)`
- `UNIQUE uq_one_pending_per_borrower_product (pending_product_id, pending_borrower_id)`
- `idx_requests_borrower_status (borrower_id, status)`
- `idx_requests_owner_status (owner_id, status)`
- `idx_requests_product_status (product_id, status)`
- `idx_requests_created (created_at)`
- FKs: `product_id → products.id`, `owner_id → users.id`, `borrower_id → users.id`,
  `decided_by/cancelled_by/completed_by → users.id ON DELETE SET NULL`
- `CHECK chk_br_dates (end_date >= start_date)`
- `CHECK chk_br_no_self (borrower_id <> owner_id)`

The generated columns + unique indexes are the database-level guarantee that:

- a product can have at most **one Accepted** request, and
- a borrower can have at most **one Pending** request per product.

---

## 7. `reviews`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int unsigned` | no | auto | PK |
| `borrow_request_id` | `int(11)` | no | — | FK → `borrow_requests.id` `ON DELETE CASCADE` |
| `product_id` | `int(11)` | yes | NULL | FK → `products.id` `ON DELETE SET NULL` |
| `reviewer_id` | `int(11)` | no | — | FK → `users.id` (borrower) |
| `reviewee_id` | `int(11)` | no | — | FK → `users.id` (owner) |
| `reviewer_role` | `enum('borrower')` | no | `'borrower'` | Only borrowers review |
| `rating` | `tinyint unsigned` | no | — | 1–5 |
| `comment` | `varchar(1000)` | yes | NULL | Optional |
| `status` | `enum('visible','hidden','removed')` | no | `'visible'` | Moderation |
| `moderation_reason` | `varchar(500)` | yes | NULL | |
| `moderated_by` | `int(11)` | yes | NULL | |
| `moderated_at` | `datetime` | yes | NULL | |
| `created_at` | `datetime` | no | `CURRENT_TIMESTAMP` | |
| `updated_at` | `datetime` | no | `CURRENT_TIMESTAMP ON UPDATE` | |

Indexes and constraints:

- `PRIMARY (id)`
- `UNIQUE uq_one_review_per_borrow (borrow_request_id, reviewer_id)`
- `idx_reviews_product_status (product_id, status)`
- `idx_reviews_reviewee_status (reviewee_id, status)`
- `idx_reviews_reviewer (reviewer_id)`
- `CHECK chk_reviews_rating (rating BETWEEN 1 AND 5)`

---

## 8. `reports`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int unsigned` | no | auto | PK |
| `reporter_id` | `int(11)` | no | — | FK → `users.id` |
| `target_type` | `enum('product','user','review')` | no | — | |
| `target_id` | `int(11)` | no | — | Id in the target table |
| `reason` | `enum('prohibited_item','fake_listing','scam_fraud','wrong_information','offensive_content','duplicate_listing','other')` | no | — | |
| `description` | `varchar(1000)` | yes | NULL | Optional |
| `status` | `enum('Open','Resolved','Dismissed')` | no | `'Open'` | |
| `resolution_action` | `enum('none','warn_user','block_user','hide_product','remove_product','hide_review','remove_review')` | yes | NULL | |
| `resolution_note` | `varchar(1000)` | yes | NULL | |
| `resolved_by` | `int(11)` | yes | NULL | FK → `users.id` `ON DELETE SET NULL` |
| `resolved_at` | `datetime` | yes | NULL | |
| `created_at` | `datetime` | no | `CURRENT_TIMESTAMP` | |
| `updated_at` | `datetime` | no | `CURRENT_TIMESTAMP ON UPDATE` | |
| `open_target_type` | generated `varchar(20)` | yes | — | `status='Open' ? target_type : NULL` |
| `open_target_id` | generated `int(11)` | yes | — | `status='Open' ? target_id : NULL` |

Indexes and constraints:

- `PRIMARY (id)`
- `UNIQUE uq_one_open_report_per_target (reporter_id, open_target_type, open_target_id)`
- `idx_reports_status (status)`
- `idx_reports_target (target_type, target_id)`
- `idx_reports_created (created_at)`

The generated columns enforce **one open report per reporter per target**.

---

## 9. `admin_activity_logs`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int unsigned` | no | auto | PK |
| `admin_id` | `int(11)` | no | — | FK → `users.id` |
| `action` | `varchar(80)` | no | — | e.g. `user.block`, `product.hide`, `report.resolve` |
| `target_type` | `varchar(30)` | yes | NULL | `user`, `product`, `review`, `report` |
| `target_id` | `int(11)` | yes | NULL | |
| `reason` | `varchar(500)` | yes | NULL | |
| `metadata` | `longtext` (`utf8mb4_bin`) | yes | NULL | JSON (`CHECK json_valid`) |
| `created_at` | `datetime` | no | `CURRENT_TIMESTAMP` | |

Indexes: `PRIMARY (id)`, `idx_activity_admin`, `idx_activity_target`,
`idx_activity_created`.

Actions recorded by `ModerationService` include:

`user.warn`, `user.block`, `user.unblock`, `product.hide`, `product.remove`,
`product.restore`, `review.hide`, `review.remove`, `review.restore`, `report.resolve`,
`report.dismiss`.

---

## 10. Known schema issues

1. **`products.user_id` has no foreign key.** The application joins `products` to `users` and
   relies on `user_id`, but the database does not enforce it. A product can therefore reference a
   deleted or missing user.
2. **Orphan product row.** The sample data contains `products.id = 28` with `user_id = 53`, but no
   user `53` exists. `product_view.php` uses an `INNER JOIN`, so this row does not render publicly;
   it is a data-integrity warning rather than a crash.
3. **`database/seed.sql` is incompatible.** It references `categories`, `tags`, `product_images`,
   `product_tags`, `platform_settings`, and columns such as `owner_id`, `title`, `area`,
   `condition`, and lowercase `availability` that do not exist here. Do not import it.
4. **Sample dump contains old test accounts.** Their passwords are not usable for a fresh setup.
   Register a new account and promote it with `database/bootstrap_admin.php`.

---

## 11. Data invariants

| Invariant | Enforced by |
|---|---|
| Email uniqueness | `UNIQUE email` |
| At most one Accepted request per product | `uq_one_accepted_per_product` |
| At most one Pending request per borrower/product | `uq_one_pending_per_borrower_product` |
| End date not before start date | `chk_br_dates` + service validation |
| Borrower cannot be the owner | `chk_br_no_self` + service validation |
| Rating 1–5 | `chk_reviews_rating` + validator |
| One review per borrow per reviewer | `uq_one_review_per_borrow` |
| One open report per reporter/target | `uq_one_open_report_per_target` |
| Public listings only | Queries filter `is_published = 1 AND moderation_status = 'active'` |
| Ratings only from visible reviews | Recalculation queries filter `status = 'visible'` |

---

## 12. Status values

| Domain | Values |
|---|---|
| User role | `user`, `admin` |
| User status | `active`, `blocked` |
| Product moderation | `active`, `hidden`, `removed` |
| Product availability | `Available`, `Not Available` |
| Borrow request | `Pending`, `Accepted`, `Rejected`, `Cancelled`, `Completed` |
| Review | `visible`, `hidden`, `removed` |
| Report | `Open`, `Resolved`, `Dismissed` |
| Report resolution | `none`, `warn_user`, `block_user`, `hide_product`, `remove_product`, `hide_review`, `remove_review` |

---

## 13. Sample image files

The sample rows reference these files in `uploads/`:

- `1788187381_arvind.png` (product 12)
- `6cb4c6bc80baa686.png` (product 19)
- `5ee1b6ba9a3c9896.gif` (product 20)

If these files are missing, the UI shows the "No Image" placeholder.
