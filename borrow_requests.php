<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Models/Review.php';

use App\Models\Review;

$userId = current_user_id();

if ($userId <= 0) {
    redirect('login.php?msg=f1');
}

$statusFilter = (string) ($_GET['status'] ?? '');
$listType = (string) ($_GET['list'] ?? 'my');
$listType = $listType === 'incoming' ? 'incoming' : 'my';

if ($statusFilter !== '' && !in_array($statusFilter, ['Pending', 'Accepted', 'Rejected', 'Cancelled', 'Completed'], true)) {
    $statusFilter = '';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$isIncoming = $listType === 'incoming';
$ownerColumn = $isIncoming ? 'owner_id' : 'borrower_id';

$countSql = "SELECT COUNT(*) FROM borrow_requests br WHERE br.$ownerColumn = ?";
$countParams = [$userId];
if ($statusFilter !== '') {
    $countSql .= ' AND br.status = ?';
    $countParams[] = $statusFilter;
}

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

$select = 'SELECT br.*, p.product_name AS product_title';
$join = ' FROM borrow_requests br INNER JOIN products p ON p.id = br.product_id';
if ($isIncoming) {
    $select .= ', u.name AS borrower_name';
    $join .= ' INNER JOIN users u ON u.id = br.borrower_id';
}

$sql = $select . $join . " WHERE br.$ownerColumn = ?";
$params = [$userId];
if ($statusFilter !== '') {
    $sql .= ' AND br.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY br.created_at DESC, br.id DESC LIMIT ? OFFSET ?';
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$reviewedIds = $isIncoming ? [] : array_map('intval', Review::reviewedBorrowIds($pdo, $userId));

$pageTitle = $isIncoming ? 'Incoming Requests' : 'My Borrow Requests';

$msg = (string) ($_GET['msg'] ?? '');
$messages = [
    'request_accepted' => ['success', 'Request accepted.'],
    'request_rejected' => ['secondary', 'Request rejected.'],
    'request_cancelled' => ['success', 'Request cancelled.'],
    'request_completed' => ['success', 'Borrow marked as returned.'],
    'conflict' => ['warning', 'That action could not be completed because the request changed. Refresh and try again.'],
    'forbidden' => ['danger', 'You are not allowed to perform that action.'],
    'not_found' => ['danger', 'Request not found.'],
    'invalid' => ['danger', 'Invalid input. Please check the dates and try again.'],
    'invalid_action' => ['danger', 'Unknown action.'],
    'error' => ['danger', 'Something went wrong. Please try again.'],
];

function request_status_class(string $status): string
{
    return match ($status) {
        'Pending' => 'info',
        'Accepted' => 'success',
        'Rejected' => 'danger',
        'Cancelled' => 'secondary',
        'Completed' => 'secondary',
        default => 'secondary',
    };
}
?>
<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body>

    <?php include 'header.php'; ?>

    <div class="container mt-4">

        <div class="bb-page-header">
            <div>
                <h1><?php echo e($pageTitle); ?></h1>
                <p>Track the borrow requests you sent or received.</p>
            </div>
            <a href="browse.php" class="btn btn-outline-secondary btn-sm">Browse products</a>
        </div>

        <div class="bb-segmented mb-3">
            <a href="?list=my" class="btn btn-outline-primary <?php echo !$isIncoming ? 'active' : ''; ?>">
                My Requests
            </a>
            <a href="?list=incoming" class="btn btn-outline-primary <?php echo $isIncoming ? 'active' : ''; ?>">
                Incoming
            </a>
        </div>

        <div class="bb-segmented mb-4">
            <a href="?list=<?php echo e($listType); ?>"
               class="btn btn-outline-secondary btn-sm px-3 <?php echo $statusFilter === '' ? 'active' : ''; ?>">
                All
            </a>
            <?php foreach (['Pending', 'Accepted', 'Rejected', 'Cancelled', 'Completed'] as $status): ?>
                <a href="?list=<?php echo e($listType); ?>&status=<?php echo e($status); ?>"
                   class="btn btn-outline-secondary btn-sm px-3 <?php echo $statusFilter === $status ? 'active' : ''; ?>">
                    <?php echo e($status); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($msg !== '' && isset($messages[$msg])): ?>
            <div class="alert alert-<?php echo e($messages[$msg][0]); ?> alert-dismissible fade show" role="alert">
                <?php echo e($messages[$msg][1]); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($requests !== []): ?>
            <div class="table-responsive bb-request-table">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <?php if ($isIncoming): ?>
                                <th>Borrower</th>
                            <?php endif; ?>
                            <th>Status</th>
                            <th>Dates</th>
                            <th>Requested</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td>
                                    <a href="product_view.php?id=<?php echo (int) $req['product_id']; ?>">
                                        <?php echo e($req['product_title']); ?>
                                    </a>
                                </td>
                                <?php if ($isIncoming): ?>
                                    <td><?php echo e($req['borrower_name'] ?? ''); ?></td>
                                <?php endif; ?>
                                <td>
                                    <span class="badge bg-<?php echo request_status_class((string) $req['status']); ?>">
                                        <?php echo e($req['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo e(date('d M Y', strtotime((string) $req['start_date']))); ?>
                                    &ndash;
                                    <?php echo e(date('d M Y', strtotime((string) $req['end_date']))); ?>
                                </td>
                                <td><?php echo e(date('d M Y H:i', strtotime((string) $req['created_at']))); ?></td>
                                <td>
                                    <?php if (!$isIncoming && (string) $req['status'] === 'Completed'): ?>
                                        <?php if (in_array((int) $req['id'], $reviewedIds, true)): ?>
                                            <span class="badge text-bg-success">Reviewed</span>
                                        <?php else: ?>
                                            <a href="product_view.php?id=<?php echo (int) $req['product_id']; ?>&review_request=<?php echo (int) $req['id']; ?>#reviews"
                                               class="btn btn-link btn-sm p-0">Leave review</a>
                                        <?php endif; ?>
                                    <?php elseif (!$isIncoming && in_array((string) $req['status'], ['Pending', 'Accepted'], true)): ?>
                                        <form action="process_request.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Cancel this borrow request?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="request_id" value="<?php echo (int) $req['id']; ?>">
                                            <button type="submit" class="btn btn-link text-danger btn-sm p-0">Cancel</button>
                                        </form>
                                    <?php elseif ($isIncoming && (string) $req['status'] === 'Pending'): ?>
                                        <form action="process_request.php" method="post" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="accept">
                                            <input type="hidden" name="request_id" value="<?php echo (int) $req['id']; ?>">
                                            <button type="submit" class="btn btn-link text-success btn-sm p-0">Accept</button>
                                        </form>
                                        <span class="text-muted">|</span>
                                        <form action="process_request.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Reject this borrow request?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="request_id" value="<?php echo (int) $req['id']; ?>">
                                            <button type="submit" class="btn btn-link text-danger btn-sm p-0">Reject</button>
                                        </form>
                                    <?php elseif ($isIncoming && (string) $req['status'] === 'Accepted'): ?>
                                        <form action="process_request.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Mark this borrow as returned and completed?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="complete">
                                            <input type="hidden" name="request_id" value="<?php echo (int) $req['id']; ?>">
                                            <button type="submit" class="btn btn-link text-success btn-sm p-0">Mark returned</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">No actions</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Request pages">
                    <ul class="pagination">
                        <?php
                        $baseQuery = '?list=' . rawurlencode($listType)
                            . ($statusFilter !== '' ? '&status=' . rawurlencode($statusFilter) : '');
                        ?>
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo e($baseQuery . '&page=' . ($page - 1)); ?>">Previous</a>
                        </li>
                        <li class="page-item disabled">
                            <span class="page-link">Page <?php echo (int) $page; ?> of <?php echo (int) $totalPages; ?></span>
                        </li>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo e($baseQuery . '&page=' . ($page + 1)); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="bb-empty-state">
                <h3><?php echo $isIncoming ? 'No incoming requests found' : 'No borrow requests found'; ?></h3>
                <p class="text-muted">
                    <?php echo $isIncoming
                        ? 'You have no incoming borrow requests matching these filters.'
                        : 'You have no borrow requests matching these filters.'; ?>
                </p>
                <a href="browse.php" class="btn btn-outline-primary">Browse products</a>
            </div>
        <?php endif; ?>
    </div>

    <?php render_footer(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>

</html>
