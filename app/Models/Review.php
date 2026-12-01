<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Review
{
    public int $id = 0;
    public int $borrow_request_id = 0;
    public ?int $product_id = null;
    public int $reviewer_id = 0;
    public int $reviewee_id = 0;
    public string $reviewer_role = 'borrower';
    public int $rating = 0;
    public ?string $comment = null;
    public string $status = 'visible';
    public ?string $moderation_reason = null;
    public ?int $moderated_by = null;
    public ?string $moderated_at = null;
    public string $created_at = '';
    public string $updated_at = '';

    public ?string $reviewer_name = null;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->borrow_request_id = (int) ($data['borrow_request_id'] ?? 0);
        $this->product_id = isset($data['product_id']) ? (int) $data['product_id'] : null;
        $this->reviewer_id = (int) ($data['reviewer_id'] ?? 0);
        $this->reviewee_id = (int) ($data['reviewee_id'] ?? 0);
        $this->reviewer_role = (string) ($data['reviewer_role'] ?? 'borrower');
        $this->rating = (int) ($data['rating'] ?? 0);
        $this->comment = isset($data['comment']) ? (string) $data['comment'] : null;
        $this->status = (string) ($data['status'] ?? 'visible');
        $this->moderation_reason = $data['moderation_reason'] ?? null;
        $this->moderated_by = isset($data['moderated_by']) ? (int) $data['moderated_by'] : null;
        $this->moderated_at = $data['moderated_at'] ?? null;
        $this->created_at = (string) ($data['created_at'] ?? '');
        $this->updated_at = (string) ($data['updated_at'] ?? '');

        $this->reviewer_name = isset($data['reviewer_name']) ? (string) $data['reviewer_name'] : null;
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function findByBorrowAndReviewer(PDO $pdo, int $borrowRequestId, int $reviewerId): ?self
    {
        $stmt = $pdo->prepare(
            'SELECT * FROM reviews WHERE borrow_request_id = ? AND reviewer_id = ? LIMIT 1'
        );
        $stmt->execute([$borrowRequestId, $reviewerId]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function existsForBorrow(PDO $pdo, int $borrowRequestId, int $reviewerId): bool
    {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM reviews WHERE borrow_request_id = ? AND reviewer_id = ? LIMIT 1'
        );
        $stmt->execute([$borrowRequestId, $reviewerId]);

        return (bool) $stmt->fetchColumn();
    }

    public static function findVisibleByProduct(PDO $pdo, int $productId, int $limit, int $offset): array
    {
        $stmt = $pdo->prepare(
            "SELECT r.*, u.name AS reviewer_name
             FROM reviews r
             INNER JOIN users u ON u.id = r.reviewer_id
             WHERE r.product_id = ? AND r.status = 'visible'
             ORDER BY r.created_at DESC, r.id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $productId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn (array $row): self => new self($row), $stmt->fetchAll());
    }

    public static function countVisibleByProduct(PDO $pdo, int $productId): int
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM reviews WHERE product_id = ? AND status = 'visible'"
        );
        $stmt->execute([$productId]);

        return (int) $stmt->fetchColumn();
    }

    public static function reviewedBorrowIds(PDO $pdo, int $reviewerId): array
    {
        $stmt = $pdo->prepare('SELECT borrow_request_id FROM reviews WHERE reviewer_id = ?');
        $stmt->execute([$reviewerId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function save(PDO $pdo): bool
    {
        $stmt = $pdo->prepare(
            'INSERT INTO reviews
                (borrow_request_id, product_id, reviewer_id, reviewee_id, reviewer_role, rating, comment, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $ok = $stmt->execute([
            $this->borrow_request_id,
            $this->product_id,
            $this->reviewer_id,
            $this->reviewee_id,
            $this->reviewer_role,
            $this->rating,
            $this->comment,
            $this->status,
        ]);

        if ($ok) {
            $this->id = (int) $pdo->lastInsertId();
        }

        return $ok;
    }
}
