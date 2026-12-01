<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('regi.php');
}

verify_csrf('regi.php?msg=csrf');

$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$phone = trim((string) ($_POST['phone'] ?? ''));
$location = trim((string) ($_POST['location'] ?? ''));

$errors = [];
$ip = client_ip();

if (rate_limit_exceeded('signup', $ip, 5, 3600)) {
    $errors[] = 'Too many signup attempts. Please try again later.';
} else {
    rate_limit_hit('signup', $ip, 3600);
}

if ($name === '' || mb_strlen($name) > 100) {
    $errors[] = 'Please enter a name up to 100 characters.';
}

if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

if (mb_strlen($password) < 8 || mb_strlen($password) > 128) {
    $errors[] = 'Password must be between 8 and 128 characters.';
}

if ($phone !== '' && mb_strlen($phone) > 20) {
    $errors[] = 'Phone number must be 20 characters or fewer.';
}

if ($location !== '' && mb_strlen($location) > 150) {
    $errors[] = 'Location must be 150 characters or fewer.';
}

$state = trim((string) ($_POST['state'] ?? ''));
$city = trim((string) ($_POST['city'] ?? ''));

if (!is_valid_indian_location($state, $city)) {
    $errors[] = 'Please select a valid state and city combination.';
}

if ($errors !== []) {
    $_SESSION['register_errors'] = $errors;
    $_SESSION['register_old'] = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'location' => $location,
        'state' => $state,
        'city' => $city,
    ];

    redirect('regi.php');
}

try {
    $statement = $pdo->prepare(
        "INSERT INTO users (name, email, password, phone, location, state, city, role, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'user', 'active')"
    );

    $statement->execute([
        $name,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $phone !== '' ? $phone : null,
        $location !== '' ? $location : null,
        $state !== '' ? $state : null,
        $city !== '' ? $city : null,
    ]);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        $errors[] = 'An account with this email already exists.';
    } else {
        error_log("Registration failed: " . $exception->getMessage());
        $errors[] = 'Registration failed. Please try again.';
    }

    $_SESSION['register_errors'] = $errors;
    $_SESSION['register_old'] = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'location' => $location,
        'state' => $state,
        'city' => $city,
    ];

    redirect('regi.php');
}

rate_limit_clear('signup', $ip);

redirect('login.php?msg=success');