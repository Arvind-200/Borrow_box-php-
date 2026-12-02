<?php

declare(strict_types=1);

namespace App\Validators;

class PasswordResetValidator
{
    public const MIN_PASSWORD_LENGTH = 8;
    public const MAX_PASSWORD_LENGTH = 128;

    /**
     * @return array{0: string, 1: string[]}
     */
    public static function validateEmail(array $input): array
    {
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $errors = [];

        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        return [$email, $errors];
    }

    /**
     * @return array{0: string, 1: string[]}
     */
    public static function validatePassword(array $input): array
    {
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? '');
        $errors = [];

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH || mb_strlen($password) > self::MAX_PASSWORD_LENGTH) {
            $errors[] = 'Password must be between 8 and 128 characters.';
        }

        if ($password !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        }

        return [$password, $errors];
    }
}
