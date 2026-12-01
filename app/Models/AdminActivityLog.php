<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class AdminActivityLog
{
    public static function record(
        PDO $pdo,
        int $adminId,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $reason = null,
        ?array $metadata = null
    ): int {
        $stmt = $pdo->prepare(
            'INSERT INTO admin_activity_logs (admin_id, action, target_type, target_id, reason, metadata)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $adminId,
            $action,
            $targetType,
            $targetId,
            $reason,
            $metadata !== null ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
