<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('product_list.php');
}

$userId = require_active_user($pdo);

verify_csrf('product_list.php?msg=csrf');

$productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
$productId = ($productId !== false && $productId > 0) ? (int) $productId : 0;

$product = require_owned_product($pdo, $productId, $userId);

[$data, $errors] = validate_product_input($_POST);

$newImage = null;
$hasNewImage = isset($_FILES['image']) && is_array($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($hasNewImage) {
    $newImage = store_product_image($_FILES['image'], $errors);
}

if ($errors !== []) {
    $_SESSION['product_errors'] = $errors;
    $_SESSION['product_old'] = $data;

    redirect('product_edit.php?id=' . $productId);
}

$imageToStore = $newImage ?? $product['image'];

try {
    $statement = $pdo->prepare(
        "UPDATE products
         SET product_name = ?, category = ?, product_condition = ?, description = ?,
             availability = ?, location = ?, rent_per_day = ?, is_published = ?, image = ?
         WHERE id = ? AND user_id = ?"
    );

    $statement->execute([
        $data['product_name'],
        $data['category'],
        $data['product_condition'],
        $data['description'],
        $data['availability'],
        $data['location'],
        $data['rent_per_day'],
        $data['is_published'],
        $imageToStore,
        $productId,
        $userId,
    ]);

    if ($newImage !== null) {
        delete_product_image($product['image']);
    }

    redirect('product_list.php?msg=updated');
} catch (PDOException $exception) {
    error_log("Product update failed: " . $exception->getMessage());

    if ($newImage !== null) {
        delete_product_image($newImage);
    }

    redirect('product_edit.php?id=' . $productId . '&msg=error');
}
