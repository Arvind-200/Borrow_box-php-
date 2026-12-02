<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Models/PasswordReset.php';
require_once __DIR__ . '/app/Core/Service.php';
require_once __DIR__ . '/app/Services/PasswordResetService.php';
require_once __DIR__ . '/app/Validators/PasswordResetValidator.php';

use App\Services\PasswordResetService;
use App\Validators\PasswordResetValidator;

if (current_user_id() > 0) {
    redirect('home.php');
}

$message = (string) ($_GET['msg'] ?? '');
$oldEmail = (string) ($_SESSION['forgot_old_email'] ?? '');
unset($_SESSION['forgot_old_email']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf('forgot_password.php?msg=csrf');

    [$email, $errors] = PasswordResetValidator::validateEmail($_POST);
    $ip = client_ip();

    if ($errors !== []) {
        $_SESSION['forgot_old_email'] = $email;
        redirect('forgot_password.php?msg=invalid');
    }

    if (rate_limit_exceeded('forgot_password_ip', $ip, 5, 900)
        || rate_limit_exceeded('forgot_password_email', $email, 5, 900)) {
        redirect('forgot_password.php?msg=rate');
    }

    rate_limit_hit('forgot_password_ip', $ip, 900);
    rate_limit_hit('forgot_password_email', $email, 900);

    try {
        $service = new PasswordResetService();
        $service->requestReset($pdo, $email, $ip);
    } catch (Throwable $exception) {
        error_log('Password reset request failed: ' . $exception->getMessage());
        redirect('forgot_password.php?msg=error');
    }

    redirect('forgot_password.php?msg=sent');
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=<?= (int) filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>

<body>

    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="col-md-4">
            <div class="card login-card p-4">
                <h2 class="text-center mb-4">Forgot Password</h2>

                <?php if ($message === 'sent'): ?>
                    <div class="alert alert-success text-center">
                        If an account exists for that email, a reset link has been sent. Please check your email.
                    </div>
                <?php elseif ($message === 'invalid'): ?>
                    <div class="alert alert-danger text-center">Please enter a valid email address.</div>
                <?php elseif ($message === 'rate'): ?>
                    <div class="alert alert-warning text-center">Too many reset requests. Please try again later.</div>
                <?php elseif ($message === 'csrf'): ?>
                    <div class="alert alert-warning text-center">Your session expired. Please try again.</div>
                <?php elseif ($message === 'error'): ?>
                    <div class="alert alert-danger text-center">Something went wrong. Please try again.</div>
                <?php endif; ?>

                <p class="text-muted text-center mb-4">
                    Enter the email address linked to your account and we will send you a reset link.
                </p>

                <form action="forgot_password.php" method="post">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label" for="forgot-email">Email Address</label>
                        <input type="email" id="forgot-email" name="email" class="form-control"
                            placeholder="Enter your email" value="<?php echo e($oldEmail); ?>" maxlength="150" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Send Reset Link</button>
                </form>

                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none">Back to login</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
