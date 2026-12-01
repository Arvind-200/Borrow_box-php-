<?php

declare(strict_types=1);

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../app/Models/Review.php';
require_once __DIR__ . '/../app/Core/Service.php';
require_once __DIR__ . '/../app/Services/ReviewService.php';
require_once __DIR__ . '/../app/Validators/ReviewValidator.php';

use App\Models\Review;
use App\Services\ReviewService;
use App\Validators\ReviewValidator;

$pdo = new PDO('mysql:host=127.0.0.1;dbname=borrowbox;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$service = new ReviewService();
$passed = 0;
$failed = 0;

function check(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "PASS: {$name}\n";
    } else {
        $failed++;
        echo "FAIL: {$name}" . ($detail !== '' ? " ({$detail})" : '') . "\n";
    }
}

function expectException(string $name, int $code, callable $fn): void
{
    try {
        $fn();
        check($name, false, 'no exception thrown');
    } catch (Throwable $exception) {
        check($name, (int) $exception->getCode() === $code, 'code=' . $exception->getCode() . ' msg=' . $exception->getMessage());
    }
}

$suffix = time() . '_' . random_int(1000, 9999);
$ownerId = 0;
$borrowerId = 0;
$productId = 0;
$requestId = 0;

try {
    $insertUser = $pdo->prepare(
        "INSERT INTO users (name, email, password, role, status, location)
         VALUES (?, ?, ?, 'user', 'active', 'Test Area')"
    );
    $insertUser->execute(['P7 Owner', "p7_owner_{$suffix}@example.test", 'x']);
    $ownerId = (int) $pdo->lastInsertId();
    $insertUser->execute(['P7 Borrower', "p7_borrower_{$suffix}@example.test", 'x']);
    $borrowerId = (int) $pdo->lastInsertId();

    $insertProduct = $pdo->prepare(
        "INSERT INTO products
            (user_id, product_name, category, product_condition, description, availability, location, is_published, moderation_status)
         VALUES (?, 'P7 Test Drill', 'Tools', 'Good', 'Test listing for reviews.', 'Available', 'Test Area', 1, 'active')"
    );
    $insertProduct->execute([$ownerId]);
    $productId = (int) $pdo->lastInsertId();

    $insertRequest = $pdo->prepare(
        "INSERT INTO borrow_requests (product_id, owner_id, borrower_id, start_date, end_date, status, completed_at, completed_by)
         VALUES (?, ?, ?, '2026-11-01', '2026-11-02', ?, ?, ?)"
    );
    $insertRequest->execute([$productId, $ownerId, $borrowerId, 'Completed', date('Y-m-d H:i:s'), $ownerId]);
    $requestId = (int) $pdo->lastInsertId();

    $pendingRequest = $pdo->prepare(
        "INSERT INTO borrow_requests (product_id, owner_id, borrower_id, start_date, end_date, status)
         VALUES (?, ?, ?, '2026-12-01', '2026-12-02', 'Pending')"
    );
    $pendingRequest->execute([$productId, $ownerId, $borrowerId]);
    $pendingRequestId = (int) $pdo->lastInsertId();

    $review = $service->createReview($pdo, $borrowerId, $requestId, 5, 'Great drill, smooth handover.');
    check('valid review creates row', $review->id > 0);
    check('review links owner and product', $review->reviewee_id === $ownerId && $review->product_id === $productId);

    $summary = $service->getProductSummary($pdo, $productId);
    check('product aggregate updated', $summary['count'] === 1 && abs($summary['average'] - 5.0) < 0.001, json_encode($summary));

    $userRating = $pdo->prepare('SELECT rating_average, review_count FROM users WHERE id = ?');
    $userRating->execute([$ownerId]);
    $owner = $userRating->fetch();
    check('owner aggregate updated', (int) $owner['review_count'] === 1 && abs((float) $owner['rating_average'] - 5.0) < 0.001);

    expectException('duplicate review rejected', 409, fn () => $service->createReview($pdo, $borrowerId, $requestId, 4, 'Again'));

    expectException('non-borrower rejected', 403, fn () => $service->createReview($pdo, $ownerId, $requestId, 4, 'Owner attempt'));

    expectException('pending request cannot be reviewed', 409, fn () => $service->createReview($pdo, $borrowerId, $pendingRequestId, 4, 'Too early'));

    $otherUser = $pdo->prepare(
        "INSERT INTO users (name, email, password, role, status, location)
         VALUES ('P7 Stranger', ?, 'x', 'user', 'active', 'Test Area')"
    );
    $otherUser->execute(["p7_stranger_{$suffix}@example.test"]);
    $strangerId = (int) $pdo->lastInsertId();

    expectException('stranger rejected', 403, fn () => $service->createReview($pdo, $strangerId, $requestId, 4, 'Not mine'));

    $secondProduct = $pdo->prepare(
        "INSERT INTO products
            (user_id, product_name, category, product_condition, description, availability, location, is_published, moderation_status)
         VALUES (?, 'P7 Second Item', 'Tools', 'Good', 'Another listing.', 'Available', 'Test Area', 1, 'active')"
    );
    $secondProduct->execute([$ownerId]);
    $secondProductId = (int) $pdo->lastInsertId();

    $secondRequest = $pdo->prepare(
        "INSERT INTO borrow_requests (product_id, owner_id, borrower_id, start_date, end_date, status, completed_at, completed_by)
         VALUES (?, ?, ?, '2026-11-05', '2026-11-06', 'Completed', ?, ?)"
    );
    $secondRequest->execute([$secondProductId, $ownerId, $borrowerId, date('Y-m-d H:i:s'), $ownerId]);
    $secondRequestId = (int) $pdo->lastInsertId();

    expectException('rating 0 rejected', 422, fn () => $service->createReview($pdo, $borrowerId, $secondRequestId, 0, 'Bad'));
    expectException('rating 6 rejected', 422, fn () => $service->createReview($pdo, $borrowerId, $secondRequestId, 6, 'Bad'));
    expectException('rating text rejected', 422, fn () => $service->createReview($pdo, $borrowerId, $secondRequestId, 'five', 'Bad'));
    expectException('overlong comment rejected', 422, fn () => $service->createReview($pdo, $borrowerId, $secondRequestId, 4, str_repeat('a', 1001)));

    [$validated, $validationErrors] = ReviewValidator::validate([
        'borrow_request_id' => $requestId,
        'rating' => '4',
        'comment' => '   ',
    ]);
    check('validator trims empty comment to null', $validationErrors === [] && $validated['comment'] === null);

    $reviewable = $service->findReviewableRequest($pdo, $productId, $borrowerId);
    check('findReviewableRequest finds completed borrow', $reviewable !== null && (int) $reviewable['id'] === $requestId);

    $reviewableById = $service->findReviewableRequestById($pdo, $requestId, $productId, $borrowerId);
    check('findReviewableRequestById finds own request', $reviewableById !== null && (int) $reviewableById['id'] === $requestId);
    check(
        'findReviewableRequestById rejects non-borrower',
        $service->findReviewableRequestById($pdo, $requestId, $productId, $ownerId) === null
    );

    $existing = $service->findExistingReview($pdo, $requestId, $borrowerId);
    check('findExistingReview returns saved review', $existing !== null && $existing->id === $review->id);

    $reviewedIds = $service->reviewedBorrowIds($pdo, $borrowerId);
    check('reviewedBorrowIds includes request', in_array($requestId, $reviewedIds, true));

    $pager = $service->getProductReviews($pdo, $productId, 1, 5);
    check('visible review listed', $pager['total'] === 1 && count($pager['reviews']) === 1);

    $pdo->prepare("UPDATE reviews SET status = 'hidden' WHERE id = ?")->execute([$review->id]);
    $service->recalculateProductRating($pdo, $productId);
    $service->recalculateUserRating($pdo, $ownerId);
    $hiddenSummary = $service->getProductSummary($pdo, $productId);
    $hiddenPager = $service->getProductReviews($pdo, $productId, 1, 5);
    check('hidden review excluded from aggregates', $hiddenSummary['count'] === 0 && abs($hiddenSummary['average']) < 0.001);
    check('hidden review excluded from list', $hiddenPager['total'] === 0);

    $pdo->prepare("UPDATE reviews SET status = 'visible' WHERE id = ?")->execute([$review->id]);
    $service->recalculateProductRating($pdo, $productId);
    $service->recalculateUserRating($pdo, $ownerId);
    $restoredSummary = $service->getProductSummary($pdo, $productId);
    check('restored review returns to aggregates', $restoredSummary['count'] === 1 && abs($restoredSummary['average'] - 5.0) < 0.001);

    $bucket = 'p7_test_' . $suffix;
    rate_limit_hit($bucket, 'u' . $borrowerId, 3600);
    check('rate limit counts a hit', $service !== null && rate_limit_count($bucket, 'u' . $borrowerId, 3600) === 1);
    rate_limit_clear($bucket, 'u' . $borrowerId);
} catch (Throwable $exception) {
    check('test run completed without fatal error', false, $exception->getMessage());
} finally {
    try {
        if ($productId > 0) {
            $pdo->prepare('DELETE r FROM reviews r INNER JOIN borrow_requests br ON br.id = r.borrow_request_id WHERE br.product_id = ?')
                ->execute([$productId]);
        }
        if (isset($secondProductId) && $secondProductId > 0) {
            $pdo->prepare('DELETE r FROM reviews r INNER JOIN borrow_requests br ON br.id = r.borrow_request_id WHERE br.product_id = ?')
                ->execute([$secondProductId]);
        }
        if ($ownerId > 0) {
            $pdo->prepare('DELETE FROM reviews WHERE reviewer_id = ? OR reviewee_id = ?')->execute([$ownerId, $ownerId]);
            $pdo->prepare('DELETE FROM borrow_requests WHERE owner_id = ? OR borrower_id = ?')->execute([$ownerId, $ownerId]);
        }
        if ($borrowerId > 0) {
            $pdo->prepare('DELETE FROM borrow_requests WHERE borrower_id = ?')->execute([$borrowerId]);
        }
        if (isset($strangerId) && $strangerId > 0) {
            $pdo->prepare('DELETE FROM borrow_requests WHERE borrower_id = ?')->execute([$strangerId]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$strangerId]);
        }
        if ($productId > 0) {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
        }
        if (isset($secondProductId) && $secondProductId > 0) {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$secondProductId]);
        }
        if ($borrowerId > 0) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$borrowerId]);
        }
        if ($ownerId > 0) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$ownerId]);
        }
    } catch (Throwable $cleanupError) {
        fwrite(STDERR, 'Cleanup warning: ' . $cleanupError->getMessage() . "\n");
    }
}

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
