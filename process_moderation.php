<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Core/Service.php';
require_once __DIR__ . '/app/Models/AdminActivityLog.php';
require_once __DIR__ . '/app/Models/Report.php';
require_once __DIR__ . '/app/Services/ReviewService.php';
require_once __DIR__ . '/app/Services/ModerationService.php';

use App\Services\ModerationService;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(403);
    exit('Method not allowed');
}

$userId = require_admin($pdo);

$action = (string) ($_POST['action'] ?? '');
$isUserStatusAction = in_array($action, ['block_user', 'unblock_user'], true);

$submittedToken = $_POST['csrf_token'] ?? '';

if (!is_string($submittedToken) || !hash_equals(csrf_token(), $submittedToken)) {
    if ($isUserStatusAction) {
        setflash('danger', 'Your session expired. Please try again.');
        redirect('admin_users.php');
    }

    http_response_code(403);
    exit('Invalid CSRF token');
}

$reportId = (int) ($_POST['report_id'] ?? 0);
$note = (string) ($_POST['note'] ?? '');

$moderation = new ModerationService();

try {
    switch ($action) {
        case 'resolve_report':
            if ($reportId <= 0) {
                http_response_code(400);
                exit('Report ID required');
            }
            $moderation->resolveReport($pdo, $userId, $reportId, 'none', $note);
            break;
        case 'dismiss_report':
            if ($reportId <= 0) {
                http_response_code(400);
                exit('Report ID required');
            }
            $moderation->dismissReport($pdo, $userId, $reportId, $note);
            break;
        case 'warn_user':
            $moderation->warnUser($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'block_user':
            $moderation->blockUser($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'unblock_user':
            $moderation->unblockUser($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'hide_product':
            $moderation->hideProduct($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'remove_product':
            $moderation->removeProduct($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'restore_product':
            $moderation->restoreProduct($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'hide_review':
            $moderation->hideReview($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'remove_review':
            $moderation->removeReview($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        case 'restore_review':
            $moderation->restoreReview($pdo, $userId, (int)($_POST['target_id'] ?? 0), $_POST['reason'] ?? '');
            break;
        default:
            http_response_code(400);
            exit('Unknown action');
    }

    if ($isUserStatusAction) {
        setflash(
            'success',
            $action === 'block_user'
                ? 'User has been blocked successfully.'
                : 'User has been unblocked successfully.'
        );
        redirect('admin_users.php');
    }

    http_response_code(200);
    exit('Action completed successfully');

} catch (Exception $exception) {
    error_log('Moderation action failed: ' . $exception->getMessage());

    $code = match ((int) $exception->getCode()) {
        400 => 400,
        403 => 403,
        404 => 404,
        409 => 409,
        422 => 422,
        default => 500,
    };

    if ($isUserStatusAction) {
        setflash($code === 409 ? 'warning' : 'danger', $exception->getMessage());
        redirect('admin_users.php');
    }

    http_response_code($code);
    exit($exception->getMessage());
}