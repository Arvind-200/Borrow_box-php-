<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Service;
use App\Models\PasswordReset;
use PDO;
use Throwable;

class PasswordResetService extends Service
{
    public const TOKEN_TTL_MINUTES = 60;

    public function requestReset(PDO $pdo, string $email, string $ip): void
    {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, status FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || (string) ($user['status'] ?? 'active') !== 'active') {
            return;
        }

        $token = bin2hex(random_bytes(32));

        $pdo->beginTransaction();

        try {
            PasswordReset::invalidateForUser($pdo, (int) $user['id']);

            $reset = new PasswordReset([
                'user_id' => (int) $user['id'],
                'token_hash' => hash('sha256', $token),
                'requested_ip' => $ip,
            ]);
            $reset->save($pdo, self::TOKEN_TTL_MINUTES);

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }

        $this->sendResetLink((string) $user['email'], (string) $user['name'], $token);
    }

    public function resetPassword(PDO $pdo, string $token, string $password): bool
    {
        $tokenHash = hash('sha256', $token);

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT id, user_id FROM password_resets
                 WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute([$tokenHash]);
            $reset = $stmt->fetch();

            if (!$reset) {
                $pdo->rollBack();

                return false;
            }

            $updateUser = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $updateUser->execute([
                password_hash($password, PASSWORD_DEFAULT),
                (int) $reset['user_id'],
            ]);

            $markUsed = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
            $markUsed->execute([(int) $reset['id']]);

            PasswordReset::invalidateForUser($pdo, (int) $reset['user_id']);

            $pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function sendResetLink(string $email, string $name, string $token): void
    {
        $directory = __DIR__ . '/../../storage/password_resets';

        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $link = $this->resetBaseUrl() . '?token=' . urlencode($token);
        $entry = sprintf(
            "[%s] To: %s <%s>\nSubject: Reset your BorrowBox password\nLink: %s\n\n",
            date('c'),
            $name,
            $email,
            $link
        );

        file_put_contents($directory . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
    }

    private function resetBaseUrl(): string
    {
        $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/borrowbox/forgot_password.php'));
        $directory = rtrim(dirname($script), '/');

        return $scheme . '://' . $host . $directory . '/reset_password.php';
    }
}
