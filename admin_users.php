<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$isAdmin = require_admin($pdo);

$flashTitles = [
    'success' => 'Success',
    'warning' => 'Heads up',
    'danger' => 'Action failed',
];

$flashType = '';
$flashMessage = '';

foreach (array_keys($flashTitles) as $flashKey) {
    $flashValue = getflash($flashKey);
    if ($flashValue !== null) {
        $flashType = $flashKey;
        $flashMessage = $flashValue;
        break;
    }
}

$statusFilter = (string) ($_GET['status'] ?? '');
if (!in_array($statusFilter, ['active', 'blocked'], true)) {
    $statusFilter = '';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$sql = "SELECT SQL_CALC_FOUND_ROWS id, name, email, role, status, created_at FROM users";

if ($statusFilter !== '') {
    $sql .= " WHERE status = ?";
}

$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($sql);
$paramIndex = 1;

if ($statusFilter !== '') {
    $stmt->bindValue($paramIndex++, $statusFilter, PDO::PARAM_STR);
}

$stmt->bindValue($paramIndex++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();

$foundRows = $pdo->query('SELECT FOUND_ROWS()')->fetchColumn();

$userStats = ['total' => 0, 'active' => 0, 'blocked' => 0];
try {
    $statsStmt = $pdo->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'active'), 0) AS active_count,
                COALESCE(SUM(status = 'blocked'), 0) AS blocked_count
         FROM users"
    );
    $statsRow = $statsStmt->fetch();
    if ($statsRow !== false) {
        $userStats['total'] = (int) $statsRow['total'];
        $userStats['active'] = (int) $statsRow['active_count'];
        $userStats['blocked'] = (int) $statsRow['blocked_count'];
    }
} catch (PDOException $exception) {
    error_log('Admin user stats failed: ' . $exception->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Users - BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=<?= (int) filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<?php render_admin_shell_start('users'); ?>

        <div class="bb-admin-page-header">
            <div>
                <h1>User Management</h1>
                <p>Review accounts and block or unblock members.</p>
            </div>
            <span class="badge text-bg-secondary"><?= (int) $foundRows ?> matching</span>
        </div>

        <div class="bb-stat-grid mb-4">
            <div class="bb-stat-card">
                <span>Total users</span>
                <strong><?= (int) $userStats['total'] ?></strong>
            </div>
            <div class="bb-stat-card is-success">
                <span>Active</span>
                <strong><?= (int) $userStats['active'] ?></strong>
            </div>
            <div class="bb-stat-card is-danger">
                <span>Blocked</span>
                <strong><?= (int) $userStats['blocked'] ?></strong>
            </div>
        </div>

        <div class="bb-filter-panel mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="admin-user-status">Account status</label>
                    <select id="admin-user-status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="blocked" <?= $statusFilter === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="admin-user-page">Page</label>
                    <input type="number" id="admin-user-page" name="page" class="form-control" value="<?= $page ?>" min="1">
                </div>
                <div class="col-6 col-md-3">
                    <button type="submit" class="btn btn-primary w-100">Apply filters</button>
                </div>
                <div class="col-12 col-md-3">
                    <a href="admin_users.php" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>

        <?php if ($users === []): ?>
            <div class="bb-empty-state">
                <h3>No users found</h3>
                <p>No accounts match these filters.</p>
                <a href="admin_users.php" class="btn btn-outline-primary">Reset filters</a>
            </div>
        <?php else: ?>
            <div class="bb-admin-table mb-3">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $i => $user): $rowNum = $i + 1; ?>
                            <tr>
                                <td><?= $rowNum ?></td>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= htmlspecialchars($user['role']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $user['status'] === 'active' ? 'success' : 'danger' ?>">
                                        <?= htmlspecialchars($user['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <?php if ($user['status'] === 'active'): ?>
                                            <form method="POST" action="process_moderation.php" class="d-inline">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="block_user">
                                                <input type="hidden" name="target_id" value="<?= $user['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Block</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($user['status'] === 'blocked'): ?>
                                            <form method="POST" action="process_moderation.php" class="d-inline">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="unblock_user">
                                                <input type="hidden" name="target_id" value="<?= $user['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-success">Unblock</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <nav aria-label="User pages">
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

<?php if ($flashType !== '' && $flashMessage !== ''): ?>
    <div class="bb-modal" id="bb-status-modal" role="dialog" aria-modal="true" aria-labelledby="bb-status-modal-title">
        <div class="bb-modal-backdrop" data-bb-modal-close></div>
        <div class="bb-modal-card">
            <div class="bb-modal-icon bb-modal-icon-<?= htmlspecialchars($flashType) ?>" aria-hidden="true">
                <?php if ($flashType === 'success'): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                <?php elseif ($flashType === 'warning'): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                        <path d="M12 9v4"/>
                        <path d="M12 17h.01"/>
                    </svg>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                <?php endif; ?>
            </div>
            <h2 class="bb-modal-title" id="bb-status-modal-title"><?= htmlspecialchars($flashTitles[$flashType]) ?></h2>
            <p class="bb-modal-message"><?= htmlspecialchars($flashMessage) ?></p>
            <button type="button" class="btn btn-primary bb-modal-ok" data-bb-modal-close>OK</button>
        </div>
    </div>
    <script>
        (function () {
            var modal = document.getElementById('bb-status-modal');
            if (!modal) {
                return;
            }

            var okButton = modal.querySelector('.bb-modal-ok');
            var isClosing = false;

            function closeModal() {
                if (isClosing) {
                    return;
                }
                isClosing = true;
                modal.classList.add('is-closing');
                window.setTimeout(function () {
                    modal.remove();
                }, 160);
            }

            modal.querySelectorAll('[data-bb-modal-close]').forEach(function (element) {
                element.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });

            if (okButton) {
                okButton.focus();
            }
        })();
    </script>
<?php endif; ?>
</body>
</html>