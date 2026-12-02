<?php

require_once __DIR__ . '/functions.php';

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

if (current_user_id() > 0) {
    redirect('home.php');
}

$message = (string) ($_GET['msg'] ?? '');
$oldEmail = (string) ($_SESSION['login_old_email'] ?? '');
unset($_SESSION['login_old_email']);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=<?= (int) filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>

<body>

    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="col-md-4">
            <div class="card login-card p-4">
                <h2 class="text-center mb-4">Login</h2>

                <?php if ($message === 'fail'): ?>
                    <div class="alert alert-danger text-center">Invalid email or password.</div>
                <?php elseif ($message === 'f1'): ?>
                    <div class="alert alert-warning text-center">Please login first.</div>
                <?php elseif ($message === 'blocked'): ?>
                    <div class="alert alert-danger text-center">Your account has been blocked. Please contact support.</div>
                <?php elseif ($message === 'rate'): ?>
                    <div class="alert alert-warning text-center">Too many login attempts. Please try again later.</div>
                <?php elseif ($message === 'csrf'): ?>
                    <div class="alert alert-warning text-center">Your session expired. Please try again.</div>
                <?php elseif ($message === 'error'): ?>
                    <div class="alert alert-danger text-center">Something went wrong. Please try again.</div>
                <?php elseif ($message === 'success'): ?>
                    <div class="alert alert-success text-center">Registration successful. Please log in.</div>
                <?php elseif ($message === 'reset'): ?>
                    <div class="alert alert-success text-center">Your password has been reset. Please log in with your new password.</div>
                <?php elseif ($message === 'logout'): ?>
                    <div class="alert alert-success text-center">You have been logged out.</div>
                <?php endif; ?>

                <form action="cheak.php" method="post">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label">Username / Email</label>
                        <input type="text" name="uid" class="form-control" placeholder="Enter your email"
                            value="<?php echo e($oldEmail); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="pd" class="form-control" placeholder="Enter password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Login</button>
                </form>

                <div class="d-flex justify-content-between mt-3">
                    <a href="regi.php" class="text-decoration-none">Create account</a>
                    <a href="forgot_password.php" class="text-decoration-none">Forgot password?</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
window.addEventListener("pageshow", function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});
</script>
</body>

</html>
