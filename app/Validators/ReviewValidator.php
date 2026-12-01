<?php

declare(strict_types=1);

namespace App\Validators;

class ReviewValidator
{
    public const MAX_COMMENT_LENGTH = 1000;

    /**
     * @return array{0: array{borrow_request_id: int, rating: int, comment: ?string}, 1: string[]}
     */
    public static function validate(array $input): array
    {
        $requestRaw = trim((string) ($input['borrow_request_id'] ?? ''));
        $ratingRaw = trim((string) ($input['rating'] ?? ''));
        $comment = trim((string) ($input['comment'] ?? ''));

        $errors = [];

        $borrowRequestId = 0;
        if ($requestRaw === '' || !ctype_digit($requestRaw) || (int) $requestRaw <= 0) {
            $errors[] = 'A valid borrow request is required.';
        } else {
            $borrowRequestId = (int) $requestRaw;
        }

        $rating = 0;
        if ($ratingRaw === '' || !ctype_digit($ratingRaw) || (int) $ratingRaw < 1 || (int) $ratingRaw > 5) {
            $errors[] = 'Rating must be a whole number from 1 to 5.';
        } else {
            $rating = (int) $ratingRaw;
        }

        if ($comment !== '' && mb_strlen($comment) > self::MAX_COMMENT_LENGTH) {
            $errors[] = 'Comment must be 1000 characters or fewer.';
        }

        return [
            [
                'borrow_request_id' => $borrowRequestId,
                'rating' => $rating,
                'comment' => $comment === '' ? null : $comment,
            ],
            $errors,
        ];
    }
}
