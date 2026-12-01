<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$user_id = require_active_user($pdo);

$status = (string) ($_GET['status'] ?? 'all');

if (!in_array($status, ['all', 'published', 'draft'], true)) {
    $status = 'all';
}

$message = (string) ($_GET['msg'] ?? '');

try {
    $products = list_user_products($pdo, $user_id, $status);
} catch (PDOException $exception) {
    error_log("Product list load failed: " . $exception->getMessage());
    $products = [];
    $message = 'error';
}

$alerts = [
    'added' => ['success', 'Product added successfully.'],
    'updated' => ['success', 'Product updated successfully.'],
    'deleted' => ['success', 'Product deleted successfully.'],
    'published' => ['success', 'Listing published.'],
    'unpublished' => ['success', 'Listing moved to drafts.'],
    'forbidden' => ['danger', 'You can only manage your own listings.'],
    'notfound' => ['warning', 'Listing not found.'],
    'csrf' => ['warning', 'Your session expired. Please try again.'],
    'error' => ['danger', 'Something went wrong. Please try again.'],
    'product_rate_limited' => ['warning', 'Too many product creation attempts. Please try again later.'],
];

$alert = $alerts[$message] ?? null;

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Products | BorrowBox</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link href="css/style.css" rel="stylesheet">

</head>

<body>

    <!-- Common Header -->
    <?php include 'header.php'; ?>


    <!-- Product List -->

    <div class="container mt-4 mb-5">

        <div class="bb-page-header">
            <div>
                <h1>My Products</h1>
                <p>Manage your listings, publish drafts, or add something new.</p>
            </div>
            <a href="product_add.php" class="btn btn-primary">+ Add Product</a>
        </div>

        <?php if ($alert !== null): ?>
            <div class="alert alert-<?php echo e($alert[0]); ?>">
                <?php echo e($alert[1]); ?>
            </div>
        <?php endif; ?>

        <div class="bb-segmented mb-4" role="group" aria-label="Filter listings by status">
            <a href="product_list.php?status=all"
                class="btn btn-outline-primary btn-sm <?php echo $status === 'all' ? 'active' : ''; ?>">
                All
            </a>
            <a href="product_list.php?status=published"
                class="btn btn-outline-primary btn-sm <?php echo $status === 'published' ? 'active' : ''; ?>">
                Published
            </a>
            <a href="product_list.php?status=draft"
                class="btn btn-outline-primary btn-sm <?php echo $status === 'draft' ? 'active' : ''; ?>">
                Drafts
            </a>
        </div>


        <div class="row g-4">

            <?php

            if ($products !== []) {

                foreach ($products as $product) {

            ?>

                    <div class="col-12 col-md-6 col-lg-4">

                        <div class="card product-card bb-product-card bb-manage-card p-3 h-100">
                            <?php if (!empty($product['image'])) { ?>

                                <img src="<?php echo e(product_image_url($product['image'])); ?>"
                                    class="product-image bb-product-image"
                                    alt="<?php echo e($product['product_name']); ?>">

                            <?php } 
                            else { ?>

                                <div class="no-image">
                                    No Image
                                </div>

                            <?php } ?>

                            <div class="card-body">

                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h2 class="card-title bb-product-title mb-0">
                                        <?php echo e($product['product_name']); ?>
                                    </h2>
                                    <div class="text-end">
                                        <span class="badge <?php echo (int) $product['is_published'] === 1 ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                            <?php echo (int) $product['is_published'] === 1 ? 'Published' : 'Draft'; ?>
                                        </span>
                                        <?php if (($product['moderation_status'] ?? 'active') !== 'active'): ?>
                                            <span class="badge text-bg-warning">
                                                <?php echo e(ucfirst((string) $product['moderation_status'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="bb-detail-facts mb-2">
                                    <span class="bb-chip bb-chip-category"><?php echo e($product['category']); ?></span>
                                    <span class="bb-chip"><?php echo e($product['product_condition']); ?></span>
                                    <span class="bb-chip"><?php echo e($product['availability']); ?></span>
                                    <span class="bb-chip"><?php echo e($product['location']); ?></span>
                                </div>

                                <p class="bb-manage-desc mb-2"><?php echo e($product['description']); ?></p>

                                <p class="bb-product-price fw-bold mb-0"><?php echo e(product_price_label($product['rent_per_day'] ?? null)); ?></p>

                                <div class="bb-manage-actions">
                                    <a href="product_edit.php?id=<?php echo (int) $product['id']; ?>"
                                        class="btn btn-outline-primary btn-sm">
                                        Edit
                                    </a>

                                    <form action="product_publish.php" method="post" class="d-inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                        <input type="hidden" name="publish" value="<?php echo (int) $product['is_published'] === 1 ? 0 : 1; ?>">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                            <?php echo (int) $product['is_published'] === 1 ? 'Unpublish' : 'Publish'; ?>
                                        </button>
                                    </form>

                                    <form action="product_delete.php" method="post" class="d-inline"
                                        onsubmit="return confirm('Delete this listing? This cannot be undone.');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            Delete
                                        </button>
                                    </form>
                                </div>

                            </div>

                        </div>

                    </div>

            <?php

                }
            } else {

                ?>
                <div class="col-12">
                    <div class="bb-empty-state">
                        <h3>No products found</h3>
                        <p>
                            <?php echo $status === 'draft' ? 'You have no draft listings.' : ($status === 'published' ? 'You have no published listings.' : 'Add your first product to get started.'); ?>
                        </p>
                        <a href="product_add.php" class="btn btn-primary">+ Add Product</a>
                    </div>
                </div>
                <?php
            }

            ?>

        </div>

    </div>

    <?php render_footer(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>

</body>

</html>
