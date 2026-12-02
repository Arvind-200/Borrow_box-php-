<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class PasswordReset
{
    public int $id = 0;
    public int $user_id = 0;
    public string $token_hash = '';
    public ?string $requested_ip = null;
    public string $expires_at = '';
    public ?string $used_at = null;
    public string $created_at = '';

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->user_id = (int) ($data['user_id'] ?? 0);
        $this->token_hash = (string) ($data['token_hash'] ?? '');
        $this->requested_ip = isset($data['requested_ip']) ? (string) $data['requested_ip'] : null;
        $this->expires_at = (string) ($data['expires_at'] ?? '');
        $this->used_at = isset($data['used_at']) ? (string) $data['used_at'] : null;
        $this->created_at = (string) ($data['created_at'] ?? '');
    }

    public static function findValidByTokenHash(PDO $pdo, string $tokenHash): ?self
    {
        $stmt = $pdo->prepare(
            'SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();

        return $row ? new self($row) : null;
    }

    public static function invalidateForUser(PDO $pdo, int $userId): void
    {
        $stmt = $pdo->prepare(
            'UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL'
        );
        $stmt->execute([$userId]);
    }

    public function save(PDO $pdo, int $ttlMinutes): bool
    {
        $stmt = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, requested_ip, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))'
        );

        $ok = $stmt->execute([
            $this->user_id,
            $this->token_hash,
            $this->requested_ip,
            $ttlMinutes,
        ]);

        if ($ok) {
            $this->id = (int) $pdo->lastInsertId();
        }

        return $ok;
    }

    public function markUsed(PDO $pdo): bool
    {
        $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');

        return $stmt->execute([$this->id]);
    }
}
