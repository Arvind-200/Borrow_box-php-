<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Models/BorrowRequest.php';
require_once __DIR__ . '/app/Core/Service.php';
require_once __DIR__ . '/app/Services/BorrowRequestService.php';

use App\Services\BorrowRequestService;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('home.php');
}

$userId = current_user_id();
if ($userId <= 0) {
    redirect('login.php?msg=f1');
}

verify_csrf('login.php?msg=csrf');

$action = (string) ($_POST['action'] ?? '');
$productId = (int) ($_POST['product_id'] ?? 0);
$requestId = (int) ($_POST['request_id'] ?? 0);

$service = new BorrowRequestService();

try {
    switch ($action) {
        case 'create':
            $service->createRequest(
                $pdo,
                $userId,
                $productId,
                (string) ($_POST['start_date'] ?? ''),
                (string) ($_POST['end_date'] ?? ''),
                (string) ($_POST['message'] ?? '')
            );
            redirect('product_view.php?id=' . $productId . '&msg=request_sent');

        case 'accept':
            $service->acceptRequest($pdo, $requestId, $userId);
            redirect('borrow_requests.php?list=incoming&msg=request_accepted');

        case 'reject':
            $service->rejectRequest($pdo, $requestId, $userId);
            redirect('borrow_requests.php?list=incoming&msg=request_rejected');

        case 'cancel':
            $service->cancelRequest($pdo, $requestId, $userId);
            redirect('borrow_requests.php?list=my&msg=request_cancelled');

        case 'complete':
            $service->completeRequest($pdo, $requestId, $userId);
            redirect('borrow_requests.php?list=incoming&msg=request_completed');

        default:
            redirect('borrow_requests.php?msg=invalid_action');
    }
} catch (Exception $exception) {
    error_log('Borrow request action failed: ' . $exception->getMessage());

    $message = match ((int) $exception->getCode()) {
        403 => 'forbidden',
        404 => 'not_found',
        409 => 'conflict',
        422 => 'invalid',
        default => 'error',
    };

    $target = $productId > 0
        ? 'product_view.php?id=' . $productId
        : 'borrow_requests.php';

    redirect($target . (str_contains($target, '?') ? '&' : '?') . 'msg=' . $message);
}
