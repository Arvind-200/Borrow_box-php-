<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Models/Review.php';
require_once __DIR__ . '/app/Core/Service.php';
require_once __DIR__ . '/app/Services/ReviewService.php';
require_once __DIR__ . '/app/Validators/ReviewValidator.php';

use App\Services\ReviewService;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('home.php');
}

$userId = require_active_user($pdo);

verify_csrf('login.php?msg=csrf');

$borrowRequestId = (int) ($_POST['borrow_request_id'] ?? 0);
$productId = (int) ($_POST['product_id'] ?? 0);

$redirectBack = static function (string $msg) use ($productId): never {
    if ($productId > 0) {
        redirect('product_view.php?id=' . $productId . '&msg=' . $msg . '#reviews');
    }

    redirect('borrow_requests.php?msg=' . $msg);
};

if (rate_limit_exceeded('review_create', 'u' . $userId, 20, 3600)) {
    $redirectBack('review_rate_limited');
}

$service = new ReviewService();

try {
    $service->createReview(
        $pdo,
        $userId,
        $borrowRequestId,
        $_POST['rating'] ?? '',
        (string) ($_POST['comment'] ?? '')
    );

    rate_limit_hit('review_create', 'u' . $userId, 3600);

    $redirectBack('review_saved');
} catch (Exception $exception) {
    error_log('Review action failed: ' . $exception->getMessage());

    $message = match ((int) $exception->getCode()) {
        403 => 'review_forbidden',
        404 => 'review_not_found',
        409 => 'review_conflict',
        422 => 'review_invalid',
        default => 'review_error',
    };

    $redirectBack($message);
}
