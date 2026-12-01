<?php

declare(strict_types=1);

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../app/Models/Report.php';
require_once __DIR__ . '/../app/Models/AdminActivityLog.php';
require_once __DIR__ . '/../app/Core/Service.php';
require_once __DIR__ . '/../app/Services/ReportService.php';
require_once __DIR__ . '/../app/Validators/ReportValidator.php';

use App\Models\AdminActivityLog;
use App\Models\Report;
use App\Services\ReportService;

$pdo = new PDO('mysql:host=127.0.0.1;dbname=borrowbox;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$service = new ReportService();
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
$reporterId = 0;
$ownerId = 0;
$reviewerId = 0;
$productId = 0;
$hiddenProductId = 0;
$secondProductId = 0;
$requestId = 0;
$reviewId = 0;

try {
    $insertUser = $pdo->prepare(
        "INSERT INTO users (name, email, password, role, status, location)
         VALUES (?, ?, 'x', 'user', 'active', 'Test Area')"
    );
    $insertUser->execute(['P8 Reporter', "p8_reporter_{$suffix}@example.test"]);
    $reporterId = (int) $pdo->lastInsertId();
    $insertUser->execute(['P8 Owner', "p8_owner_{$suffix}@example.test"]);
    $ownerId = (int) $pdo->lastInsertId();
    $insertUser->execute(['P8 Reviewer', "p8_reviewer_{$suffix}@example.test"]);
    $reviewerId = (int) $pdo->lastInsertId();

    $insertProduct = $pdo->prepare(
        "INSERT INTO products
            (user_id, product_name, category, product_condition, description, availability, location, is_published, moderation_status)
         VALUES (?, ?, 'Tools', 'Good', 'Test listing.', 'Available', 'Test Area', 1, ?)"
    );
    $insertProduct->execute([$ownerId, 'P8 Reportable Item', 'active']);
    $productId = (int) $pdo->lastInsertId();
    $insertProduct->execute([$ownerId, 'P8 Hidden Item', 'hidden']);
    $hiddenProductId = (int) $pdo->lastInsertId();
    $insertProduct->execute([$ownerId, 'P8 Second Item', 'active']);
    $secondProductId = (int) $pdo->lastInsertId();

    $insertRequest = $pdo->prepare(
        "INSERT INTO borrow_requests (product_id, owner_id, borrower_id, start_date, end_date, status, completed_at, completed_by)
         VALUES (?, ?, ?, '2026-11-01', '2026-11-02', 'Completed', ?, ?)"
    );
    $insertRequest->execute([$productId, $ownerId, $reviewerId, date('Y-m-d H:i:s'), $ownerId]);
    $requestId = (int) $pdo->lastInsertId();

    $insertReview = $pdo->prepare(
        "INSERT INTO reviews (borrow_request_id, product_id, reviewer_id, reviewee_id, rating, comment, status)
         VALUES (?, ?, ?, ?, 4, 'Test review for reporting.', 'visible')"
    );
    $insertReview->execute([$requestId, $productId, $reviewerId, $ownerId]);
    $reviewId = (int) $pdo->lastInsertId();

    $productReport = $service->createReport($pdo, $reporterId, 'product', $productId, 'wrong_information', 'Photos do not match.');
    check('product report created', $productReport->id > 0 && $productReport->status === 'Open');

    $stored = Report::findById($pdo, $productReport->id);
    check('report persisted with reason', $stored !== null && $stored->reason === 'wrong_information');

    expectException('duplicate open product report rejected', 409, fn () => $service->createReport($pdo, $reporterId, 'product', $productId, 'fake_listing', 'Again'));

    $userReport = $service->createReport($pdo, $reporterId, 'user', $ownerId, 'scam_fraud', null);
    check('user report created with null description', $userReport->id > 0 && $userReport->description === null);

    $reviewReport = $service->createReport($pdo, $reporterId, 'review', $reviewId, 'offensive_content', 'Rude.');
    check('review report created', $reviewReport->id > 0);

    expectException('self report rejected', 403, fn () => $service->createReport($pdo, $reporterId, 'user', $reporterId, 'other', null));
    expectException('own listing report rejected', 403, fn () => $service->createReport($pdo, $ownerId, 'product', $productId, 'other', null));
    expectException('own review report rejected', 403, fn () => $service->createReport($pdo, $reviewerId, 'review', $reviewId, 'other', null));

    expectException('invalid target type rejected', 422, fn () => $service->createReport($pdo, $reporterId, 'category', $productId, 'other', null));
    expectException('invalid reason rejected', 422, fn () => $service->createReport($pdo, $reporterId, 'product', $secondProductId, 'not_a_reason', null));
    expectException('overlong description rejected', 422, fn () => $service->createReport($pdo, $reporterId, 'product', $secondProductId, 'other', str_repeat('a', 1001)));
    expectException('missing target id rejected', 422, fn () => $service->createReport($pdo, $reporterId, 'product', 0, 'other', null));

    expectException('unknown product rejected', 404, fn () => $service->createReport($pdo, $reporterId, 'product', 999999999, 'other', null));
    expectException('unknown user rejected', 404, fn () => $service->createReport($pdo, $reporterId, 'user', 999999999, 'other', null));
    expectException('unknown review rejected', 404, fn () => $service->createReport($pdo, $reporterId, 'review', 999999999, 'other', null));
    expectException('hidden product rejected', 409, fn () => $service->createReport($pdo, $reporterId, 'product', $hiddenProductId, 'other', null));

    $pdo->prepare("UPDATE reviews SET status = 'hidden' WHERE id = ?")->execute([$reviewId]);
    expectException('hidden review rejected', 409, fn () => $service->createReport($pdo, $reporterId, 'review', $reviewId, 'other', null));
    $pdo->prepare("UPDATE reviews SET status = 'visible' WHERE id = ?")->execute([$reviewId]);

    $secondReport = $service->createReport($pdo, $reporterId, 'product', $secondProductId, 'duplicate_listing', '');
    check('empty description stored as null', $secondReport->id > 0 && $secondReport->description === null);

    $labelCount = count(Report::reasonLabels());
    check('seven reason labels available', $labelCount === 7);

    $adminLogId = AdminActivityLog::record($pdo, $ownerId, 'test.action', 'product', $productId, 'test', ['k' => 'v']);
    check('activity log can be written', $adminLogId > 0);

    $bucket = 'p8_test_' . $suffix;
    for ($i = 0; $i < 10; $i++) {
        rate_limit_hit($bucket, 'u' . $reporterId, 3600);
    }
    check('report rate limit reached at 10', rate_limit_exceeded($bucket, 'u' . $reporterId, 10, 3600));
    rate_limit_clear($bucket, 'u' . $reporterId);
} catch (Throwable $exception) {
    check('test run completed without fatal error', false, $exception->getMessage());
} finally {
    try {
        if ($reporterId > 0) {
            $pdo->prepare('DELETE FROM reports WHERE reporter_id = ?')->execute([$reporterId]);
        }
        if ($ownerId > 0) {
            $pdo->prepare("DELETE FROM admin_activity_logs WHERE admin_id = ? AND action = 'test.action'")->execute([$ownerId]);
        }
        if ($reviewId > 0) {
            $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$reviewId]);
        }
        if ($ownerId > 0) {
            $pdo->prepare('DELETE FROM borrow_requests WHERE owner_id = ? OR borrower_id = ?')->execute([$ownerId, $ownerId]);
        }
        foreach ([$productId, $hiddenProductId, $secondProductId] as $pid) {
            if ($pid > 0) {
                $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$pid]);
            }
        }
        foreach ([$reporterId, $reviewerId, $ownerId] as $uid) {
            if ($uid > 0) {
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
            }
        }
    } catch (Throwable $cleanupError) {
        fwrite(STDERR, 'Cleanup warning: ' . $cleanupError->getMessage() . "\n");
    }
}

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
