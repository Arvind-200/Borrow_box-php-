<?php

declare(strict_types=1);

namespace App\Validators;

use App\Models\Report;

class ReportValidator
{
    public const MAX_DESCRIPTION_LENGTH = 1000;

    /**
     * @return array{0: array{target_type: string, target_id: int, reason: string, description: ?string}, 1: string[]}
     */
    public static function validate(array $input): array
    {
        $targetType = trim((string) ($input['target_type'] ?? ''));
        $targetRaw = trim((string) ($input['target_id'] ?? ''));
        $reason = trim((string) ($input['reason'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));

        $errors = [];

        if (!in_array($targetType, Report::TYPES, true)) {
            $errors[] = 'Choose a valid report target.';
        }

        $targetId = 0;
        if ($targetRaw === '' || !ctype_digit($targetRaw) || (int) $targetRaw <= 0) {
            $errors[] = 'A valid report target is required.';
        } else {
            $targetId = (int) $targetRaw;
        }

        if (!in_array($reason, Report::REASONS, true)) {
            $errors[] = 'Choose a valid report reason.';
        }

        if ($description !== '' && mb_strlen($description) > self::MAX_DESCRIPTION_LENGTH) {
            $errors[] = 'Description must be 1000 characters or fewer.';
        }

        return [
            [
                'target_type' => $targetType,
                'target_id' => $targetId,
                'reason' => $reason,
                'description' => $description === '' ? null : $description,
            ],
            $errors,
        ];
    }
}
