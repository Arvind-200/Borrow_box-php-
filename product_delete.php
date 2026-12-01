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

try {
    $statement = $pdo->prepare(
        "DELETE FROM products WHERE id = ? AND user_id = ?"
    );
    $statement->execute([$productId, $userId]);

    delete_product_image($product['image']);

    redirect('product_list.php?msg=deleted');
} catch (PDOException $exception) {
    error_log("Product delete failed: " . $exception->getMessage());

    redirect('product_list.php?msg=error');
}
