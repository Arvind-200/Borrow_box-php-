<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

try {
    $categories = public_categories($pdo);
    $locations = public_locations($pdo);
} catch (PDOException $exception) {
    error_log("Categories load failed: " . $exception->getMessage());
    $categories = [];
    $locations = [];
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body>

    <a href="#main-content" class="bb-skip-link">Skip to main content</a>

    <?php include 'header.php'; ?>

    <div class="container mt-4 mb-5" id="main-content">

        <div class="bb-page-header">
            <div>
                <h1>Browse by Category</h1>
                <p>Choose a category or area to see available products.</p>
            </div>
            <a href="browse.php" class="btn btn-outline-primary btn-sm">Browse all products</a>
        </div>

        <div class="row g-4">

            <?php if ($categories !== []): ?>

                <?php foreach ($categories as $category): ?>

                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="browse.php?category=<?php echo rawurlencode((string) $category['category']); ?>"
                            class="text-decoration-none text-reset d-block h-100"
                            aria-label="Category: <?php echo e($category['category']); ?>">
                            <div class="card category-card h-100 p-4">
                                <h2 class="h5 card-title mb-2"><?php echo e($category['category']); ?></h2>
                                <p class="text-muted mb-0">
                                    <?php echo (int) $category['product_count']; ?>
                                    <?php echo (int) $category['product_count'] === 1 ? 'product' : 'products'; ?>
                                </p>
                            </div>
                        </a>
                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="bb-empty-state">
                        <h3>No categories yet</h3>
                        <p>Categories appear when public products are added.</p>
                        <a href="browse.php" class="btn btn-outline-primary">Browse products</a>
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <h2 class="h4 mt-5 mb-3">Browse by area</h2>

        <div class="row g-4">

            <?php if ($locations !== []): ?>

                <?php foreach ($locations as $location): ?>

                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="browse.php?location=<?php echo rawurlencode((string) $location['location']); ?>"
                            class="text-decoration-none text-reset d-block h-100">
                            <div class="card category-card h-100 p-4">
                                <h3 class="h5 card-title mb-2"><?php echo e($location['location']); ?></h3>
                                <p class="text-muted mb-0">
                                    <?php echo (int) $location['product_count']; ?>
                                    <?php echo (int) $location['product_count'] === 1 ? 'product' : 'products'; ?>
                                </p>
                            </div>
                        </a>
                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="bb-empty-state">
                        <h3>No areas listed yet</h3>
                        <p>Areas appear when public products are added.</p>
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>

    <?php render_footer(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
