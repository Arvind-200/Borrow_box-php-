<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Models/PasswordReset.php';
require_once __DIR__ . '/app/Core/Service.php';
require_once __DIR__ . '/app/Services/PasswordResetService.php';
require_once __DIR__ . '/app/Validators/PasswordResetValidator.php';

use App\Models\PasswordReset;
use App\Services\PasswordResetService;
use App\Validators\PasswordResetValidator;

if (current_user_id() > 0) {
    redirect('home.php');
}

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$message = (string) ($_GET['msg'] ?? '');
$errors = [];

$reset = $token === ''
    ? null
    : PasswordReset::findValidByTokenHash($pdo, hash('sha256', $token));

if ($reset === null) {
    $errors[] = 'This reset link is invalid or has expired.';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf('reset_password.php?token=' . urlencode($token) . '&msg=csrf');

    [$password, $passwordErrors] = PasswordResetValidator::validatePassword($_POST);
    $errors = array_merge($errors, $passwordErrors);

    if ($reset !== null && $errors === []) {
        try {
            $service = new PasswordResetService();
            $updated = $service->resetPassword($pdo, $token, $password);
        } catch (Throwable $exception) {
            error_log('Password reset failed: ' . $exception->getMessage());
            $updated = false;
        }

        if ($updated) {
            session_regenerate_id(true);
            redirect('login.php?msg=reset');
        }

        $reset = null;
        $errors[] = 'This reset link is invalid or has expired.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=<?= (int) filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>

<body>

    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="col-md-4">
            <div class="card login-card p-4">
                <h2 class="text-center mb-4">Reset Password</h2>

                <?php if ($message === 'csrf'): ?>
                    <div class="alert alert-warning text-center">Your session expired. Please try again.</div>
                <?php endif; ?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($reset !== null): ?>
                    <p class="text-muted text-center mb-4">Choose a new password for your account.</p>

                    <form action="reset_password.php" method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="token" value="<?php echo e($token); ?>">

                        <div class="mb-3">
                            <label class="form-label" for="reset-password">New Password</label>
                            <input type="password" id="reset-password" name="password" class="form-control"
                                placeholder="Create a new password" minlength="8" maxlength="128" required>
                            <div class="form-text">Use 8 to 128 characters.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="reset-password-confirm">Confirm New Password</label>
                            <input type="password" id="reset-password-confirm" name="password_confirm" class="form-control"
                                placeholder="Confirm your new password" minlength="8" maxlength="128" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">Reset Password</button>
                    </form>
                <?php else: ?>
                    <div class="text-center">
                        <a href="forgot_password.php" class="btn btn-primary w-100 py-2">Request a new link</a>
                    </div>
                <?php endif; ?>

                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none">Back to login</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
