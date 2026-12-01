<?php
require_once __DIR__ . '/functions.php';

// If already logged in as admin, redirect to admin console
if (current_user_id() > 0) {
    $userRole = $_SESSION['user_role'] ?? 'user';
    if ($userRole === 'admin') {
        redirect('admin_users.php');
    } else {
        redirect('home.php');
    }
}

$message = (string) ($_GET['msg'] ?? '');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<div class="container d-flex justify-content-center align-items-center min-vh-100">
    <div class="col-md-4">
        <div class="card login-card p-4">
            <h2 class="text-center mb-4">Admin Login</h2>

            <?php if ($message === 'fail'): ?>
                <div class="alert alert-danger text-center">Invalid admin email or password.</div>
            <?php elseif ($message === 'blocked'): ?>
                <div class="alert alert-danger text-center">Admin account is blocked.</div>
            <?php elseif ($message === 'rate'): ?>
                <div class="alert alert-warning text-center">Too many login attempts. Please try again later.</div>
            <?php elseif ($message === 'csrf'): ?>
                <div class="alert alert-warning text-center">Your session expired. Please try again.</div>
            <?php elseif ($message === 'error'): ?>
                <div class="alert alert-danger text-center">Something went wrong. Please try again.</div>
            <?php endif; ?>

            <form action="admin_cheak.php" method="post">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label class="form-label">Admin Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2">Login to Admin Console</button>
            </form>

            <div class="text-center mt-3">
                <a href="login.php" class="text-decoration-none">← Back to regular login</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>