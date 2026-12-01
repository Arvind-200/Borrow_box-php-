<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$isAdmin = require_admin($pdo);

$statusFilter = (string) ($_GET['status'] ?? '');
if (!in_array($statusFilter, ['Open', 'Resolved', 'Dismissed'], true)) {
    $statusFilter = '';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$sql = "SELECT SQL_CALC_FOUND_ROWS r.*, u.name AS reporter_name
     FROM reports r
     LEFT JOIN users u ON u.id = r.reporter_id";

if ($statusFilter !== '') {
    $sql .= " WHERE r.status = ?";
}

$sql .= " ORDER BY r.created_at DESC, r.id DESC LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($sql);
$paramIndex = 1;

if ($statusFilter !== '') {
    $stmt->bindValue($paramIndex++, $statusFilter, PDO::PARAM_STR);
}

$stmt->bindValue($paramIndex++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->execute();
$reports = $stmt->fetchAll();

$foundRows = $pdo->query('SELECT FOUND_ROWS()')->fetchColumn();

$reportStats = ['total' => 0, 'open' => 0, 'resolved' => 0, 'dismissed' => 0];
try {
    $statsStmt = $pdo->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'Open'), 0) AS open_count,
                COALESCE(SUM(status = 'Resolved'), 0) AS resolved_count,
                COALESCE(SUM(status = 'Dismissed'), 0) AS dismissed_count
         FROM reports"
    );
    $statsRow = $statsStmt->fetch();
    if ($statsRow !== false) {
        $reportStats['total'] = (int) $statsRow['total'];
        $reportStats['open'] = (int) $statsRow['open_count'];
        $reportStats['resolved'] = (int) $statsRow['resolved_count'];
        $reportStats['dismissed'] = (int) $statsRow['dismissed_count'];
    }
} catch (PDOException $exception) {
    error_log('Admin report stats failed: ' . $exception->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports - BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=<?= (int) filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<?php render_admin_shell_start('reports'); ?>

        <div class="bb-admin-page-header">
            <div>
                <h1>Reports Management</h1>
                <p>Review reports for products, users, and reviews.</p>
            </div>
            <span class="badge text-bg-secondary"><?= (int) $foundRows ?> matching</span>
        </div>

        <div class="bb-stat-grid mb-4">
            <div class="bb-stat-card">
                <span>Total reports</span>
                <strong><?= (int) $reportStats['total'] ?></strong>
            </div>
            <div class="bb-stat-card is-warning">
                <span>Open</span>
                <strong><?= (int) $reportStats['open'] ?></strong>
            </div>
            <div class="bb-stat-card is-success">
                <span>Resolved</span>
                <strong><?= (int) $reportStats['resolved'] ?></strong>
            </div>
            <div class="bb-stat-card is-danger">
                <span>Dismissed</span>
                <strong><?= (int) $reportStats['dismissed'] ?></strong>
            </div>
        </div>

        <div class="bb-filter-panel mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="admin-report-status">Report status</label>
                    <select id="admin-report-status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="Open" <?= $statusFilter === 'Open' ? 'selected' : '' ?>>Open</option>
                        <option value="Resolved" <?= $statusFilter === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                        <option value="Dismissed" <?= $statusFilter === 'Dismissed' ? 'selected' : '' ?>>Dismissed</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="admin-report-page">Page</label>
                    <input type="number" id="admin-report-page" name="page" class="form-control" value="<?= $page ?>" min="1">
                </div>
                <div class="col-6 col-md-3">
                    <button type="submit" class="btn btn-primary w-100">Apply filters</button>
                </div>
                <div class="col-12 col-md-3">
                    <a href="admin_reports.php" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>

        <?php if ($reports === []): ?>
            <div class="bb-empty-state">
                <h3>No reports found</h3>
                <p>No reports match these filters.</p>
                <a href="admin_reports.php" class="btn btn-outline-primary">Reset filters</a>
            </div>
        <?php else: ?>
            <div class="bb-admin-table mb-3">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Target</th>
                            <th>Reporter</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $i => $report): $rowNum = $i + 1; ?>
                            <tr>
                                <td><?= $rowNum ?></td>
                                <td>
                                    <?php
                                    $targetType = $report['target_type'];
                                    $targetId = (int) $report['target_id'];
                                    if ($targetType === 'product') {
                                        $pStmt = $pdo->prepare('SELECT product_name, user_id FROM products WHERE id = ? LIMIT 1');
                                        $pStmt->execute([$targetId]);
                                        $p = $pStmt->fetch();
                                        echo $p ? htmlspecialchars($p['product_name']) : 'Product not found';
                                    } elseif ($targetType === 'user') {
                                        $uStmt = $pdo->prepare('SELECT name, status FROM users WHERE id = ? LIMIT 1');
                                        $uStmt->execute([$targetId]);
                                        $u = $uStmt->fetch();
                                        echo $u ? htmlspecialchars($u['name']) . ($u['status'] === 'blocked' ? ' (blocked)' : '') : 'User not found';
                                    } elseif ($targetType === 'review') {
                                        $rStmt = $pdo->prepare('SELECT id, rating FROM reviews WHERE id = ? LIMIT 1');
                                        $rStmt->execute([$targetId]);
                                        $r = $rStmt->fetch();
                                        echo $r ? 'Review #'.($r['id']) : 'Review not found';
                                    }
                                    ?>
                                </td>
                                <td><?= htmlspecialchars($report['reporter_name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($report['reason'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="badge bg-<?= match($report['status']) {
                                        'Open' => 'secondary',
                                        'Resolved' => 'success',
                                        'Dismissed' => 'dark'
                                    } ?>">
                                        <?= $report['status'] ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars(date('d M Y, H:i', strtotime($report['created_at']))) ?></td>
                                <td>
                                    <form method="POST" action="process_moderation.php" style="display:inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                        <button type="submit" name="action" value="resolve_report" class="btn btn-sm btn-outline-primary resolve-btn" data-action="resolve_report">Resolve</button>
                        <button type="submit" name="action" value="dismiss_report" class="btn btn-sm btn-outline-danger dismiss-btn" data-action="dismiss_report">Dismiss</button>
                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <nav aria-label="Report pages">
                <ul class="pagination mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?status=<?= $statusFilter ?>&page=<?= $page - 1 ?>">Previous</a>
                    </li>
                    <li class="page-item disabled">
                        <span class="page-link">Page <?= $page ?> of <?= ceil($foundRows / $perPage) ?></span>
                    </li>
                    <li class="page-item <?= $page >= ceil($foundRows / $perPage) ? 'disabled' : '' ?>">
                        <a class="page-link" href="?status=<?= $statusFilter ?>&page=<?= $page + 1 ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

<?php render_admin_shell_end(); ?>
</body>
</html>