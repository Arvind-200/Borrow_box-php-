<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class BorrowRequest
{
    public int $id = 0;
    public int $product_id = 0;
    public int $owner_id = 0;
    public int $borrower_id = 0;
    public string $start_date = '';
    public string $end_date = '';
    public ?string $message = null;
    public string $status = 'Pending';
    public ?string $decided_at = null;
    public ?int $decided_by = null;
    public ?string $cancelled_at = null;
    public ?int $cancelled_by = null;
    public ?string $completed_at = null;
    public ?int $completed_by = null;
    public string $created_at = '';
    public string $updated_at = '';

    public ?string $product_name = null;
    public ?string $image = null;
    public ?string $rent_per_day = null;
    public ?string $borrower_name = null;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->product_id = (int) ($data['product_id'] ?? 0);
        $this->owner_id = (int) ($data['owner_id'] ?? 0);
        $this->borrower_id = (int) ($data['borrower_id'] ?? 0);
        $this->start_date = (string) ($data['start_date'] ?? '');
        $this->end_date = (string) ($data['end_date'] ?? '');
        $this->message = isset($data['message']) ? (string) $data['message'] : null;
        $this->status = (string) ($data['status'] ?? 'Pending');
        $this->decided_at = $data['decided_at'] ?? null;
        $this->decided_by = isset($data['decided_by']) ? (int) $data['decided_by'] : null;
        $this->cancelled_at = $data['cancelled_at'] ?? null;
        $this->cancelled_by = isset($data['cancelled_by']) ? (int) $data['cancelled_by'] : null;
        $this->completed_at = $data['completed_at'] ?? null;
        $this->completed_by = isset($data['completed_by']) ? (int) $data['completed_by'] : null;
        $this->created_at = (string) ($data['created_at'] ?? '');
        $this->updated_at = (string) ($data['updated_at'] ?? '');

        $this->product_name = isset($data['product_name']) ? (string) $data['product_name'] : null;
        $this->image = isset($data['image']) ? (string) $data['image'] : null;
        $this->rent_per_day = isset($data['rent_per_day']) ? (string) $data['rent_per_day'] : null;
        $this->borrower_name = isset($data['borrower_name']) ? (string) $data['borrower_name'] : null;
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function findByProductAndBorrower(PDO $pdo, int $productId, int $borrowerId): ?self
    {
        $stmt = $pdo->prepare(
            'SELECT * FROM borrow_requests
             WHERE product_id = ? AND borrower_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT 1'
        );
        $stmt->execute([$productId, $borrowerId]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function findAcceptedByProduct(PDO $pdo, int $productId): ?self
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM borrow_requests WHERE product_id = ? AND status = 'Accepted' LIMIT 1"
        );
        $stmt->execute([$productId]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function findByBorrower(PDO $pdo, int $borrowerId, ?string $status = null): array
    {
        $sql = 'SELECT br.*, p.product_name, p.image, p.rent_per_day
                FROM borrow_requests br
                INNER JOIN products p ON p.id = br.product_id
                WHERE br.borrower_id = ?';
        $params = [$borrowerId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND br.status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY br.created_at DESC, br.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(static fn (array $row): self => new self($row), $stmt->fetchAll());
    }

    public static function findByOwner(PDO $pdo, int $ownerId, ?string $status = null): array
    {
        $sql = 'SELECT br.*, p.product_name, p.image, p.rent_per_day, u.name AS borrower_name
                FROM borrow_requests br
                INNER JOIN products p ON p.id = br.product_id
                INNER JOIN users u ON u.id = br.borrower_id
                WHERE br.owner_id = ?';
        $params = [$ownerId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND br.status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY br.created_at DESC, br.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(static fn (array $row): self => new self($row), $stmt->fetchAll());
    }

    public function save(PDO $pdo): bool
    {
        if ($this->id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE borrow_requests
                 SET status = ?, decided_at = ?, decided_by = ?,
                     cancelled_at = ?, cancelled_by = ?,
                     completed_at = ?, completed_by = ?
                 WHERE id = ?'
            );

            return $stmt->execute([
                $this->status,
                $this->decided_at,
                $this->decided_by,
                $this->cancelled_at,
                $this->cancelled_by,
                $this->completed_at,
                $this->completed_by,
                $this->id,
            ]);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO borrow_requests
                (product_id, owner_id, borrower_id, start_date, end_date, message, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $ok = $stmt->execute([
            $this->product_id,
            $this->owner_id,
            $this->borrower_id,
            $this->start_date,
            $this->end_date,
            $this->message,
            $this->status,
        ]);

        if ($ok) {
            $this->id = (int) $pdo->lastInsertId();
        }

        return $ok;
    }
}
