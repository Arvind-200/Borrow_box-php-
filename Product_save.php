<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('product_add.php');
}

$userId = require_active_user($pdo);

verify_csrf('product_add.php?msg=csrf');

if (rate_limit_exceeded('product_create', 'u' . $userId, 10, 3600)) {
    redirect('product_list.php?msg=product_rate_limited');
}

rate_limit_hit('product_create', 'u' . $userId, 3600);

[$data, $errors] = validate_product_input($_POST);

$imageName = null;

if (!isset($_FILES['image']) || !is_array($_FILES['image']) || (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Please upload a product image.';
} else {
    $imageName = store_product_image($_FILES['image'], $errors);
}

if ($errors !== []) {
    $_SESSION['product_errors'] = $errors;
    $_SESSION['product_old'] = $data;

    redirect('product_add.php');
}

try {
    $statement = $pdo->prepare(
        "INSERT INTO products
            (user_id, product_name, category, product_condition, description,
             availability, location, image, rent_per_day, is_published, moderation_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')"
    );

    $statement->execute([
        $userId,
        $data['product_name'],
        $data['category'],
        $data['product_condition'],
        $data['description'],
        $data['availability'],
        $data['location'],
        $imageName,
        $data['rent_per_day'],
        $data['is_published'],
    ]);

    redirect('product_list.php?msg=added');
} catch (PDOException $exception) {
    error_log("Product save failed: " . $exception->getMessage());

    if ($imageName !== null) {
        delete_product_image($imageName);
    }

    redirect('product_add.php?msg=error');
}
