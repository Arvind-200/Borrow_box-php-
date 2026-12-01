<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Report
{
    public const TYPE_PRODUCT = 'product';
    public const TYPE_USER = 'user';
    public const TYPE_REVIEW = 'review';

    public const TYPES = [self::TYPE_PRODUCT, self::TYPE_USER, self::TYPE_REVIEW];

    public const REASONS = [
        'prohibited_item',
        'fake_listing',
        'scam_fraud',
        'wrong_information',
        'offensive_content',
        'duplicate_listing',
        'other',
    ];

    public const RESOLUTION_ACTIONS = [
        'none',
        'warn_user',
        'block_user',
        'hide_product',
        'remove_product',
        'hide_review',
        'remove_review',
    ];

    public int $id = 0;
    public int $reporter_id = 0;
    public string $target_type = '';
    public int $target_id = 0;
    public string $reason = '';
    public ?string $description = null;
    public string $status = 'Open';
    public ?string $resolution_action = null;
    public ?string $resolution_note = null;
    public ?int $resolved_by = null;
    public ?string $resolved_at = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->reporter_id = (int) ($data['reporter_id'] ?? 0);
        $this->target_type = (string) ($data['target_type'] ?? '');
        $this->target_id = (int) ($data['target_id'] ?? 0);
        $this->reason = (string) ($data['reason'] ?? '');
        $this->description = isset($data['description']) ? (string) $data['description'] : null;
        $this->status = (string) ($data['status'] ?? 'Open');
        $this->resolution_action = $data['resolution_action'] ?? null;
        $this->resolution_note = $data['resolution_note'] ?? null;
        $this->resolved_by = isset($data['resolved_by']) ? (int) $data['resolved_by'] : null;
        $this->resolved_at = $data['resolved_at'] ?? null;
        $this->created_at = (string) ($data['created_at'] ?? '');
        $this->updated_at = (string) ($data['updated_at'] ?? '');
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM reports WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function findOpen(PDO $pdo, int $reporterId, string $targetType, int $targetId): ?self
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM reports
             WHERE reporter_id = ? AND target_type = ? AND target_id = ? AND status = 'Open'
             LIMIT 1"
        );
        $stmt->execute([$reporterId, $targetType, $targetId]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function reasonLabels(): array
    {
        return [
            'prohibited_item' => 'Prohibited or restricted item',
            'fake_listing' => 'Fake listing',
            'scam_fraud' => 'Scam or fraud',
            'wrong_information' => 'Wrong information',
            'offensive_content' => 'Offensive content',
            'duplicate_listing' => 'Duplicate listing',
            'other' => 'Other',
        ];
    }

    public function save(PDO $pdo): bool
    {
        $stmt = $pdo->prepare(
            'INSERT INTO reports (reporter_id, target_type, target_id, reason, description, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        $ok = $stmt->execute([
            $this->reporter_id,
            $this->target_type,
            $this->target_id,
            $this->reason,
            $this->description,
            $this->status,
        ]);

        if ($ok) {
            $this->id = (int) $pdo->lastInsertId();
        }

        return $ok;
    }
}
