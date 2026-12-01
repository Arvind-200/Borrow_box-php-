<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Models/Report.php';
require_once __DIR__ . '/app/Core/Service.php';
require_once __DIR__ . '/app/Services/ReportService.php';
require_once __DIR__ . '/app/Validators/ReportValidator.php';

use App\Services\ReportService;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('home.php');
}

$userId = require_active_user($pdo);

verify_csrf('login.php?msg=csrf');

$productId = (int) ($_POST['product_id'] ?? 0);
$anchor = (string) ($_POST['anchor'] ?? '');

$redirectBack = static function (string $msg) use ($productId, $anchor): never {
    if ($productId > 0) {
        $hash = $anchor === 'reviews' ? '#reviews' : '';
        redirect('product_view.php?id=' . $productId . '&msg=' . $msg . $hash);
    }

    redirect('home.php?msg=' . $msg);
};

if (rate_limit_exceeded('report_create', 'u' . $userId, 10, 3600)) {
    $redirectBack('report_rate_limited');
}

$service = new ReportService();

try {
    $service->createReport(
        $pdo,
        $userId,
        $_POST['target_type'] ?? '',
        $_POST['target_id'] ?? '',
        $_POST['reason'] ?? '',
        (string) ($_POST['description'] ?? '')
    );

    rate_limit_hit('report_create', 'u' . $userId, 3600);

    $redirectBack('report_saved');
} catch (Exception $exception) {
    error_log('Report action failed: ' . $exception->getMessage());

    $message = match ((int) $exception->getCode()) {
        403 => 'report_forbidden',
        404 => 'report_not_found',
        409 => 'report_conflict',
        422 => 'report_invalid',
        default => 'report_error',
    };

    $redirectBack($message);
}
