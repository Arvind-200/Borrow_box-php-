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

$requested = filter_var($_POST['publish'] ?? null, FILTER_VALIDATE_INT);
$target = ((int) $product['is_published'] === 1) ? 0 : 1;

if ($requested === 0 || $requested === 1) {
    $target = (int) $requested;
}

try {
    $statement = $pdo->prepare(
        "UPDATE products SET is_published = ? WHERE id = ? AND user_id = ?"
    );
    $statement->execute([$target, $productId, $userId]);

    redirect('product_list.php?msg=' . ($target === 1 ? 'published' : 'unpublished'));
} catch (PDOException $exception) {
    error_log("Product publication change failed: " . $exception->getMessage());

    redirect('product_list.php?msg=error');
}
