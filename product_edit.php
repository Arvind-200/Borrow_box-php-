<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$userId = require_active_user($pdo);

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$productId = ($productId !== false && $productId > 0) ? (int) $productId : 0;

$product = require_owned_product($pdo, $productId, $userId);

$errors = $_SESSION['product_errors'] ?? [];
$old = $_SESSION['product_old'] ?? [];
unset($_SESSION['product_errors'], $_SESSION['product_old']);

if (!is_array($errors)) {
    $errors = [];
}

if (!is_array($old)) {
    $old = [];
}

$message = (string) ($_GET['msg'] ?? '');

$formValues = array_merge($product, $old);
$formValues['id'] = (int) $product['id'];

$formAction = 'Product_update.php';
$submitLabel = 'Save Changes';
$isEdit = true;
$currentImage = (string) ($product['image'] ?? '');
$cancelUrl = 'product_list.php';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product | BorrowBox</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body>

    <?php include 'header.php'; ?>

    <div class="container mt-4 mb-5">

        <div class="bb-page-header">
            <div>
                <h1>Edit Product</h1>
                <p>Update the details of your listing.</p>
            </div>
            <a href="product_list.php" class="btn btn-outline-secondary btn-sm">My Products</a>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">

                <?php if ($message === 'csrf'): ?>
                    <div class="alert alert-warning">Your session expired. Please try again.</div>
                <?php elseif ($message === 'error'): ?>
                    <div class="alert alert-danger">Product could not be saved. Please try again.</div>
                <?php endif; ?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="card register-card p-4">
                    <?php include __DIR__ . '/_product_form.php'; ?>
                </div>

            </div>
        </div>
    </div>

    <?php render_footer(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>

</html>
