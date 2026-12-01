<?php

declare(strict_types=1);

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../app/Models/Report.php';
require_once __DIR__ . '/../app/Models/AdminActivityLog.php';
require_once __DIR__ . '/../app/Core/Service.php';
require_once __DIR__ . '/../app/Services/ModerationService.php';
require_once __DIR__ . '/../app/Validators/ReportValidator.php';

use App\Models\AdminActivityLog;
use App\Models\Report;
use App\Services\ModerationService;

$pdo = new PDO('mysql:host=127.0.0.1;dbname=borrowbox;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$service = new ModerationService();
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
        check($name, (int) $exception->getCode() === $code, 'code=' . $exception->getCode() . ' msg=' . substr($exception->getMessage(), 0, 50));
    }
}

$suffix = time() . '_' . random_int(1000, 9999);
$adminId = 0;
$userId = 0;
$productId = 0;
$requestId = 0;
$reviewId = 0;
$reportId = 0;

 // Setup users and data
 $insertAdmin = $pdo->prepare(
     "INSERT INTO users (name, email, password, role, status, location)
      VALUES ('Admin', 'admin_test_{$suffix}@example.test', 'x', 'admin', 'active', 'Admin Area')"
 );
 $insertAdmin->execute();
 $adminId = (int) $pdo->lastInsertId();

 $insertUser = $pdo->prepare(
     "INSERT INTO users (name, email, password, role, status, location)
      VALUES ('Test User', 'user_test_{$suffix}@example.test', 'x', 'user', 'active', 'User Area')"
 );
 $insertUser->execute();
 $userId = (int) $pdo->lastInsertId();

 $insertProduct = $pdo->prepare(
     "INSERT INTO products
      (user_id, product_name, category, product_condition, description, availability, location, is_published, moderation_status)
     VALUES (?, 'P8 Test Product', 'Tools', 'Good', 'Test product for moderation.', 'Available', 'User Area', 1, 'active')"
 );
 $insertProduct->execute([$userId]);
 $productId = (int) $pdo->lastInsertId();

 $insertRequest = $pdo->prepare(
     "INSERT INTO borrow_requests (product_id, owner_id, borrower_id, start_date, end_date, status, completed_at, completed_by)
      VALUES (?, ?, ?, '2026-11-01', '2026-11-02', 'Completed', date('Y-m-d H:i:s'), $userId)"
 );
 $insertRequest->execute();
 $requestId = (int) $pdo->lastInsertId();

 $insertReview = $pdo->prepare(
     "INSERT INTO reviews (borrow_request_id, product_id, reviewer_id, reviewee_id, rating, comment, status)
      VALUES (?, ?, ?, ?, 4, 'Good product.', 'visible')"
 );
 $insertReview->execute([$requestId, $productId, $userId, $userId]);
 $reviewId = (int) $pdo->lastInsertId();

 // Test 1: Bootstrap admin exists
 check('bootstrap admin exists', $adminId > 0);

 // Test 2: warnUser
 $service = new ModerationService();
 $service->warnUser($pdo, $adminId, $userId, 'Test warning');
 $userStmt = $pdo->prepare('SELECT warning_count, last_warned_at FROM users WHERE id = ?');
 $userStmt->execute([$userId]);
 $user = $userStmt->fetch();
 check('warnUser increments count', (int) $user['warning_count'] === 1);
 check('warnUser sets last_warned_at', strtotime($user['last_warned_at']) > 0);

 // Test 3: warnUser self rejected
 expectException('warnUser self rejected', 403, fn () => $service->warnUser($pdo, $adminId, $adminId, 'test'));

 // Test 5: blockUser sets blocked
 $service->blockUser($pdo, $adminId, $userId, 'Test block');
 $userStmt2 = $pdo->prepare('SELECT status FROM users WHERE id = ?');
 $userStmt2->execute([$userId]);
 $buser = $userStmt2->fetch();
 check('blockUser sets blocked', (string) $buser['status'] === 'blocked');

 // Test 5b: blockUser self rejected
 expectException('blockUser self rejected', 403, fn () => $service->blockUser($pdo, $adminId, $adminId, 'test'));

 // Test 5c: blockUser rejects admin
 expectException('blockUser admin rejected', 403, fn () => $service->blockUser($pdo, $adminId, $adminId, 'test'));

 // Test 5d: blockUser rejects already blocked
 expectException('blockUser already blocked', 409, fn () => $service->blockUser($pdo, $adminId, $userId, 'test'));

 // Test 6: unblockUser
 $service->unblockUser($pdo, $adminId, $userId);
 $userStmt3 = $pdo->prepare('SELECT status FROM users WHERE id = ?');
 $userStmt3->execute([$userId]);
 $ubuser = $userStmt3->fetch();
 check('unblockUser restores active', (string) $ubuser['status'] === 'active');

 // Test 6b: unblockUser rejects if not blocked
 expectException('unblockUser not blocked', 409, fn () => $service->unblockUser($pdo, $adminId, $userId));

 // Test 7: hideProduct active→hidden
 $service->hideProduct($pdo, $adminId, $productId, 'Test hide reason');
 $productStmt = $pdo->prepare('SELECT moderation_status FROM products WHERE id = ?');
 $productStmt->execute([$productId]);
 $p = $productStmt->fetch();
 check('hideProduct sets hidden', (string) $p['moderation_status'] === 'hidden');

 // Test 7b: hideProduct rejects non-active
 $insertProduct2 = $pdo->prepare(
     "INSERT INTO products
         (user_id, product_name, category, product_condition, description, availability, location, is_published, moderation_status)
     VALUES (?, 'P8 Hidden Test', 'Tools', 'Good', 'Test', 'Available', 'Test Area', 1, 'hidden')"
 );
 $insertProduct2->execute([$userId]);
 $hiddenProductId = (int) $pdo->lastInsertId();
 expectException('hideProduct non-active rejected', 409, fn () => $service->hideProduct($pdo, $adminId, $hiddenProductId, 'reason'));

 // Test 8: removeProduct hidden→removed
 $service->removeProduct($pdo, $adminId, $hiddenProductId, 'Test remove reason');
 $productStmt2 = $pdo->prepare('SELECT moderation_status FROM products WHERE id = ?');
 $productStmt2->execute([$hiddenProductId]);
 $p2 = $productStmt2->fetch();
 check('removeProduct sets removed', (string) $p2['moderation_status'] === 'removed');

 // Test 8b: removeProduct rejects already removed
 expectException('removeProduct already removed', 409, fn () => $service->removeProduct($pdo, $adminId, $hiddenProductId, 'reason'));

 // Test 9: restoreProduct removed→active
 $service->restoreProduct($pdo, $adminId, $hiddenProductId, 'Test restore reason');
 $productStmt3 = $pdo->prepare('SELECT moderation_status FROM products WHERE id = ?');
 $productStmt3->execute([$hiddenProductId]);
 $p3 = $productStmt3->fetch();
 check('restoreProduct sets active', (string) $p3['moderation_status'] === 'active');

 // Test 10: hideReview visible→hidden
 $service->hideReview($pdo, $adminId, $reviewId, 'Test hide review reason');
 $reviewStmt = $pdo->prepare('SELECT status FROM reviews WHERE id = ?');
 $reviewStmt->execute([$reviewId]);
 $r = $reviewStmt->fetch();
 check('hideReview sets hidden', (string) $r['status'] === 'hidden');

 // Test 10b: hideReview rejects non-visible
 $insertReview2 = $pdo->prepare(
     "INSERT INTO reviews (borrow_request_id, product_id, reviewer_id, reviewee_id, rating, comment, status)
      VALUES (?, ?, ?, ?, 4, 'Another test review.', 'visible')"
 );
 $insertReview2->execute([$requestId, $productId, $userId, $userId]);
 $hiddenReviewId = (int) $pdo->lastInsertId();
 expectException('hideReview non-visible rejected', 409, fn () => $service->hideReview($pdo, $adminId, $hiddenReviewId, 'reason'));

 // Test 11: removeReview visible→removed
 $service->removeReview($pdo, $adminId, $reviewId, 'Test remove review reason');
 $reviewStmt2 = $pdo->prepare('SELECT status FROM reviews WHERE id = ?');
 $reviewStmt2->execute([$reviewId]);
 $r2 = $reviewStmt2->fetch();
 check('removeReview sets removed', (string) $r2['status'] === 'removed');

 // Test 11b: removeReview rejects already removed
 expectException('removeReview already removed', 409, fn () => $service->removeReview($pdo, $adminId, $reviewId, 'reason'));

 // Test 12: restoreReview removed→visible
 $service->restoreReview($pdo, $adminId, $reviewId, 'Test restore review reason');
 $reviewStmt3 = $pdo->prepare('SELECT status FROM reviews WHERE id = ?');
 $reviewStmt3->execute([$reviewId]);
 $r3 = $reviewStmt3->fetch();
 check('restoreReview sets visible', (string) $r3['status'] === 'visible');

 // Test 12b: restoreReview rejects if already visible
 expectException('restoreReview already visible', 409, fn () => $service->restoreReview($pdo, $adminId, $reviewId, 'reason'));

 // Test 13: resolveReport none
 $report = $service->createReport($pdo, $userId, 'product', $productId, 'test reason', 'test note');
 $resolveReport = $service->resolveReport($pdo, $adminId, $report->id, 'none', 'test note');
 check('resolveReport none sets Resolved', $resolveReport->status === 'Resolved');
 $reportStmt = $pdo->prepare('SELECT status, resolution_action, resolution_note FROM reports WHERE id = ?');
 $reportStmt->execute([$report->id]);
 $rpt = $reportStmt->fetch();
 check('resolveReport none has action none', $rpt['resolution_action'] === 'none');
 check('resolveReport none has note', $rpt['resolution_note'] === 'test note');

 // Test 14: resolveReport warn_user on product target
 $productReport = $service->createReport($pdo, $userId, 'product', $productId, 'wrong_information', 'Photos do not match');
 $service->resolveReport($pdo, $adminId, $productReport->id, 'warn_user', 'Test resolution note');
 $userStmt4 = $pdo->prepare('SELECT warning_count FROM users WHERE id = ?');
 $userStmt4->execute([$userId]);
 $u4 = $userStmt4->fetch();
 check('resolveReport warn_user increments warning count', (int) $u4['warning_count'] === 1);

 // Test 15: dismissReport
 $report2 = $service->createReport($pdo, $userId, 'product', $productId, 'duplicate', null);
 $service->dismissReport($pdo, $adminId, $report2->id, 'test dismiss note');
 $reportStmt2 = $pdo->prepare('SELECT status, resolution_action FROM reports WHERE id = ?');
 $reportStmt2->execute([$report2->id]);
 $rpt2 = $reportStmt2->fetch();
 check('dismissReport sets Dismissed', $rpt2['status'] === 'Dismissed');
 check('dismissReport action is none', $rpt2['resolution_action'] === 'none');

 // Test 15b: dismissReport rejects non-Open
 $pdo->prepare("UPDATE reports SET status = 'Resolved' WHERE id = ?")->execute([$report2->id]);
 expectException('dismissReport non-Open rejected', 409, fn () => $service->dismissReport($pdo, $adminId, $report2->id, 'note'));

 // Test 17: activity log count
 $adminLogCount = $pdo->query("SELECT COUNT(*) FROM admin_activity_logs")->fetchColumn();
 check('activity logs exist', $adminLogCount > 0);

 // Cleanup
 try {
     if ($productId > 0) {
         $pdo->prepare("DELETE FROM reviews WHERE product_id = ?")->execute([$productId]);
         $pdo->prepare("DELETE FROM borrow_requests WHERE product_id = ?")->execute([$productId]);
         $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
     }
     if ($hiddenProductId > 0) {
         $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$hiddenProductId]);
     }
     if ($reviewId > 0) {
         $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$reviewId]);
     }
     if ($reportId > 0) {
         $pdo->prepare('DELETE FROM reports WHERE id = ?')->execute([$reportId]);
     }
     if ($userId > 0) {
         $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
     }
     if ($adminId > 0) {
         $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$adminId]);
     }
 } catch (Throwable $e) {
     // Best effort cleanup
 }

 echo "\n{$passed} passed, {$failed} failed\n";
 exit($failed === 0 ? 0 : 1);