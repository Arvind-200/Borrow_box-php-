<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_login.php');
}

verify_csrf('admin_login.php?msg=csrf');

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$ip = client_ip();

if (rate_limit_exceeded('admin_login', $ip, 5, 900)) {
    redirect('admin_login.php?msg=rate');
}

if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    rate_limit_hit('admin_login', $ip, 900);
    redirect('admin_login.php?msg=fail');
}

try {
    $statement = $pdo->prepare(
        "SELECT id, name, email, password, role, status
         FROM users
         WHERE email = ?
         LIMIT 1"
    );
    $statement->execute([$email]);
    $user = $statement->fetch();
} catch (PDOException $exception) {
    error_log("Admin login lookup failed: " . $exception->getMessage());
    redirect('admin_login.php?msg=error');
}

if (!$user || !password_verify($password, $user['password'])) {
    rate_limit_hit('admin_login', $ip, 900);
    redirect('admin_login.php?msg=fail');
}

if (($user['status'] ?? 'active') === 'blocked') {
    rate_limit_hit('admin_login', $ip, 900);
    redirect('admin_login.php?msg=blocked');
}

if ((string) ($user['role'] ?? '') !== 'admin') {
    rate_limit_hit('admin_login', $ip, 900);
    redirect('admin_login.php?msg=fail');
}

rate_limit_clear('admin_login', $ip);

session_regenerate_id(true);

$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_role'] = $user['role'] ?: 'user';

// Keep the older session keys used by existing pages.
$_SESSION['uid'] = $user['email'];
$_SESSION['pd'] = true;

unset($_SESSION['login_old_email']);

redirect('admin_users.php');