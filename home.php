<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$islog = current_user_id() > 0;

$statement = $pdo->query(
    "SELECT id, user_id, product_name, category, product_condition, description,
            availability, location, created_at, image, rent_per_day,
            rating_average, review_count
     FROM products
     WHERE is_published = 1 AND moderation_status = 'active'
     ORDER BY created_at DESC, id DESC
     LIMIT 8"
);
$products = $statement->fetchAll();

$categoryCounts = [];

try {
    foreach (public_categories($pdo) as $categoryRow) {
        $categoryCounts[(string) $categoryRow['category']] = (int) $categoryRow['product_count'];
    }
} catch (PDOException $exception) {
    error_log('Home categories load failed: ' . $exception->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body class="home-page">

    <a href="#main-content" class="bb-skip-link">Skip to main content</a>

    <?php include 'header.php'; ?>

    <main id="main-content">

        <section class="home-hero">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">

                    <div class="col-lg-7">
                        <span class="home-eyebrow">Community borrowing, made simple</span>

                        <h1 class="home-hero-title">
                            Borrow what you need.
                            <span>Share what you don't.</span>
                        </h1>

                        <p class="home-hero-copy">
                            Find tools, books, electronics, and more from people near you.
                            Flexible daily rates, local pickups, and a community you can trust.
                        </p>

                        <form action="browse.php" method="get" class="home-search" role="search">
                            <div class="home-search-field">
                                <label for="home-search-input" class="visually-hidden">Search products</label>
                                <input type="search"
                                    id="home-search-input"
                                    name="q"
                                    class="form-control form-control-lg"
                                    placeholder="Search products, categories..."
                                    autocomplete="off"
                                    data-suggestions>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg home-search-button">Search</button>
                        </form>

                        <div class="home-hero-actions">
                            <?php if (!$islog): ?>
                                <a href="regi.php" class="btn btn-primary px-4 py-2">Create free account</a>
                                <a href="login.php" class="btn btn-outline-primary px-4 py-2">Login</a>
                            <?php else: ?>
                                <a href="product_list.php" class="btn btn-primary px-4 py-2">Manage products</a>
                                <a href="profile.php" class="btn btn-outline-primary px-4 py-2">My profile</a>
                            <?php endif; ?>
                        </div>

                        <ul class="home-trust-list">
                            <li>Local listings</li>
                            <li>Daily rental rates</li>
                            <li>Community reviews</li>
                        </ul>
                    </div>

                    <div class="col-lg-5">
                        <div class="home-steps-card">
                            <h2>How BorrowBox works</h2>
                            <ol class="home-steps">
                                <li>
                                    <span class="home-step-number" aria-hidden="true">1</span>
                                    <div>
                                        <strong>Find what you need</strong>
                                        <p>Search by product, category, or area to see what is available nearby.</p>
                                    </div>
                                </li>
                                <li>
                                    <span class="home-step-number" aria-hidden="true">2</span>
                                    <div>
                                        <strong>Send a request</strong>
                                        <p>Choose your dates and send the owner a borrowing request.</p>
                                    </div>
                                </li>
                                <li>
                                    <span class="home-step-number" aria-hidden="true">3</span>
                                    <div>
                                        <strong>Pick up and borrow</strong>
                                        <p>Arrange a local pickup, use the item, and return it as agreed.</p>
                                    </div>
                                </li>
                            </ol>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <section class="home-categories-section" aria-labelledby="home-categories-title">
            <div class="container">
                <div class="home-section-heading">
                    <div>
                        <span class="home-kicker">Explore</span>
                        <h2 id="home-categories-title">Browse by category</h2>
                    </div>
                    <a href="categories.php" class="btn btn-outline-primary btn-sm">All categories</a>
                </div>

                <div class="row g-4">
                    <?php foreach ($categoryCounts as $categoryName => $categoryCount): ?>
                        <div class="col-6 col-md-4 col-lg">
                            <a href="browse.php?category=<?php echo rawurlencode($categoryName); ?>"
                                class="home-category-card"
                                aria-label="Category: <?php echo e($categoryName); ?>">
                                <span class="home-category-mark" aria-hidden="true">
                                    <?php echo e(mb_substr($categoryName, 0, 1)); ?>
                                </span>
                                <span class="home-category-name"><?php echo e($categoryName); ?></span>
                                <span class="home-category-count">
                                    <?php echo $categoryCount; ?>
                                    <span class="visually-hidden">Number of products</span>
                                    <?php echo $categoryCount === 1 ? 'listing' : 'listings'; ?>
                                </span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="home-products" id="products-section" aria-labelledby="home-products-title">
            <div class="container">
                <div class="home-section-heading">
                    <div>
                        <span class="home-kicker">Fresh listings</span>
                        <h2 id="home-products-title">Available products</h2>
                        <p>Recently added items from the BorrowBox community.</p>
                    </div>
                    <a href="browse.php" class="btn btn-outline-primary">Browse all</a>
                </div>

                <?php if ($products !== []): ?>

                    <div class="row g-4">
                        <?php foreach ($products as $product): ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <?php echo render_product_card($product); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>

                    <div class="home-empty-state">
                        <div class="home-empty-mark" aria-hidden="true">
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 8l-9-5-9 5 9 5 9-5z"></path>
                                <path d="M3 8v8l9 5 9-5V8"></path>
                                <path d="M12 13v8"></path>
                            </svg>
                        </div>
                        <h3>No products available yet</h3>
                        <p>Check back soon, or add the first listing for your community.</p>
                        <?php if ($islog): ?>
                            <a href="product_add.php" class="btn btn-primary">Add a product</a>
                        <?php else: ?>
                            <a href="regi.php" class="btn btn-primary">Get started</a>
                        <?php endif; ?>
                    </div>

                <?php endif; ?>
            </div>
        </section>

        <section class="home-cta-section">
            <div class="container">
                <div class="home-cta">
                    <div>
                        <h2>Have something gathering dust?</h2>
                        <p>List it on BorrowBox, set your daily rate, and help someone nearby get the job done.</p>
                    </div>
                    <a href="<?php echo $islog ? 'product_add.php' : 'regi.php'; ?>" class="btn btn-lg px-4 py-2">
                        <?php echo $islog ? 'List an item' : 'Join BorrowBox'; ?>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <?php render_footer(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>

</html>
