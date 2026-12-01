<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$errors = [];

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}

$category = trim((string) ($_GET['category'] ?? ''));
if (mb_strlen($category) > 50) {
    $category = mb_substr($category, 0, 50);
}

$location = trim((string) ($_GET['location'] ?? ''));
if (mb_strlen($location) > 150) {
    $location = mb_substr($location, 0, 150);
}

$allowedAvailability = ['Available', 'Not Available'];
$availability = trim((string) ($_GET['availability'] ?? ''));
if (!in_array($availability, $allowedAvailability, true)) {
    $availability = '';
}

$allowedSorts = ['recommended', 'price_asc', 'price_desc', 'newest'];
$sort = (string) ($_GET['sort'] ?? 'recommended');
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'recommended';
}

$minPriceRaw = trim((string) ($_GET['min_price'] ?? ''));
$maxPriceRaw = trim((string) ($_GET['max_price'] ?? ''));
$minPrice = null;
$maxPrice = null;
$applyPriceFilters = true;

if ($minPriceRaw !== '') {
    if (!is_numeric($minPriceRaw) || (float) $minPriceRaw < 0 || (float) $minPriceRaw > 99999999.99) {
        $errors[] = 'Minimum price must be a number between 0 and 99999999.99.';
        $applyPriceFilters = false;
    } else {
        $minPrice = round((float) $minPriceRaw, 2);
    }
}

if ($maxPriceRaw !== '') {
    if (!is_numeric($maxPriceRaw) || (float) $maxPriceRaw < 0 || (float) $maxPriceRaw > 99999999.99) {
        $errors[] = 'Maximum price must be a number between 0 and 99999999.99.';
        $applyPriceFilters = false;
    } else {
        $maxPrice = round((float) $maxPriceRaw, 2);
    }
}

if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    $errors[] = 'Minimum price cannot be greater than maximum price.';
    $applyPriceFilters = false;
}

$pageInput = filter_var($_GET['page'] ?? '1', FILTER_VALIDATE_INT);
$page = ($pageInput !== false && $pageInput > 0) ? (int) $pageInput : 1;
$perPage = 12;

$where = [
    "is_published = 1",
    "moderation_status = 'active'",
];
$params = [];

if ($q !== '') {
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
    $like = '%' . $escaped . '%';
    $where[] = '(product_name LIKE ? OR description LIKE ? OR category LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($category !== '') {
    $where[] = 'category = ?';
    $params[] = $category;
}

if ($location !== '') {
    $where[] = 'location = ?';
    $params[] = $location;
}

if ($availability !== '') {
    $where[] = 'availability = ?';
    $params[] = $availability;
}

if ($applyPriceFilters && $minPrice !== null) {
    $where[] = 'rent_per_day IS NOT NULL AND rent_per_day >= ?';
    $params[] = $minPrice;
}

if ($applyPriceFilters && $maxPrice !== null) {
    $where[] = 'rent_per_day IS NOT NULL AND rent_per_day <= ?';
    $params[] = $maxPrice;
}

$whereSql = implode(' AND ', $where);

$orderBy = match ($sort) {
    'price_asc' => 'rent_per_day IS NULL ASC, rent_per_day ASC, id DESC',
    'price_desc' => 'rent_per_day IS NULL ASC, rent_per_day DESC, id DESC',
    'newest' => 'created_at DESC, id DESC',
    default => "CASE WHEN availability = 'Available' THEN 0 ELSE 1 END ASC, created_at DESC, id DESC",
};

try {
    $countStatement = $pdo->prepare("SELECT COUNT(*) FROM products WHERE " . $whereSql);
    $countStatement->execute($params);
    $totalProducts = (int) $countStatement->fetchColumn();

    $totalPages = $totalProducts > 0 ? (int) ceil($totalProducts / $perPage) : 0;
    $page = $totalPages > 0 ? min($page, $totalPages) : 1;
    $offset = ($page - 1) * $perPage;

    $productStatement = $pdo->prepare(
        "SELECT id, user_id, product_name, category, product_condition, description,
                availability, location, created_at, image, rent_per_day,
                rating_average, review_count
         FROM products
         WHERE " . $whereSql . "
         ORDER BY " . $orderBy . "
         LIMIT " . $perPage . " OFFSET " . $offset
    );
    $productStatement->execute($params);
    $products = $productStatement->fetchAll();

    $categories = public_categories($pdo);
    $locations = public_locations($pdo);
} catch (PDOException $exception) {
    error_log("Browse load failed: " . $exception->getMessage());
    $products = [];
    $categories = [];
    $locations = [];
    $totalProducts = 0;
    $totalPages = 0;
    $errors[] = 'Products could not be loaded. Please try again.';
}

$filterParams = [];

if ($q !== '') {
    $filterParams['q'] = $q;
}
if ($category !== '') {
    $filterParams['category'] = $category;
}
if ($location !== '') {
    $filterParams['location'] = $location;
}
if ($availability !== '') {
    $filterParams['availability'] = $availability;
}
if ($minPriceRaw !== '') {
    $filterParams['min_price'] = $minPriceRaw;
}
if ($maxPriceRaw !== '') {
    $filterParams['max_price'] = $maxPriceRaw;
}
if ($sort !== 'recommended') {
    $filterParams['sort'] = $sort;
}

$pageUrl = static fn (int $targetPage): string => 'browse.php?' . http_build_query(
    array_merge($filterParams, ['page' => $targetPage])
);

$chips = [];

if ($q !== '') {
    $chips[] = [
        'label' => 'Search: ' . $q,
        'remove' => 'browse.php?' . http_build_query(array_diff_key($filterParams, ['q' => ''])),
    ];
}
if ($category !== '') {
    $chips[] = [
        'label' => 'Category: ' . $category,
        'remove' => 'browse.php?' . http_build_query(array_diff_key($filterParams, ['category' => ''])),
    ];
}
if ($location !== '') {
    $chips[] = [
        'label' => 'Area: ' . $location,
        'remove' => 'browse.php?' . http_build_query(array_diff_key($filterParams, ['location' => ''])),
    ];
}
if ($availability !== '') {
    $chips[] = [
        'label' => 'Availability: ' . $availability,
        'remove' => 'browse.php?' . http_build_query(array_diff_key($filterParams, ['availability' => ''])),
    ];
}
if ($minPriceRaw !== '') {
    $chips[] = [
        'label' => 'Min price: Rs. ' . $minPriceRaw,
        'remove' => 'browse.php?' . http_build_query(array_diff_key($filterParams, ['min_price' => ''])),
    ];
}
if ($maxPriceRaw !== '') {
    $chips[] = [
        'label' => 'Max price: Rs. ' . $maxPriceRaw,
        'remove' => 'browse.php?' . http_build_query(array_diff_key($filterParams, ['max_price' => ''])),
    ];
}
if ($sort !== 'recommended') {
    $chips[] = [
        'label' => 'Sort: ' . str_replace('_', ' ', $sort),
        'remove' => 'browse.php?' . http_build_query(array_diff_key($filterParams, ['sort' => ''])),
    ];
}

$sortLabels = [
    'recommended' => 'Recommended',
    'price_asc' => 'Price: low to high',
    'price_desc' => 'Price: high to low',
    'newest' => 'Newest first',
];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Products | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body>

    <a href="#main-content" class="bb-skip-link">Skip to main content</a>

    <?php include 'header.php'; ?>

    <div class="container mt-4 mb-5" id="main-content">

        <div class="bb-page-header">
            <div>
                <h1>Browse Products</h1>
                <p>Search and filter public listings from the BorrowBox community.</p>
            </div>
            <a href="categories.php" class="btn btn-outline-secondary btn-sm">Categories</a>
        </div>

        <?php if ($errors !== []): ?>
            <div class="alert alert-warning">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php
        // Helper: determine whether any filter is active, used for Reset visibility
        $hasFilters = ($q !== '' || $category !== '' || $location !== '' || $availability !== '' || $sort !== 'recommended');
        ?>

        <div class="bb-filter-panel mb-4">
            <form action="browse.php" method="get">
                <div class="row g-3 align-items-end">

                    <div class="col-lg-4 position-relative">
                        <label class="form-label" for="browse-search">Search</label>
                        <input type="search" id="browse-search" name="q" class="form-control"
                            value="<?php echo e($q); ?>"
                            placeholder="Product name, description, category"
                            autocomplete="off"
                            data-suggestions>
                    </div>

                    <div class="col-6 col-lg-2">
                        <label class="form-label" for="browse-category">Category</label>
                        <select id="browse-category" name="category" class="form-select">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $categoryRow): ?>
                                <option value="<?php echo e($categoryRow['category']); ?>"
                                    <?php echo $category === (string) $categoryRow['category'] ? 'selected' : ''; ?>>
                                    <?php echo e($categoryRow['category']); ?>
                                    (<?php echo (int) $categoryRow['product_count']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-6 col-lg-2">
                        <label class="form-label" for="browse-location">Area</label>
                        <select id="browse-location" name="location" class="form-select">
                            <option value="">All areas</option>
                            <?php foreach ($locations as $locationRow): ?>
                                <option value="<?php echo e($locationRow['location']); ?>"
                                    <?php echo $location === (string) $locationRow['location'] ? 'selected' : ''; ?>>
                                    <?php echo e($locationRow['location']); ?>
                                    (<?php echo (int) $locationRow['product_count']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-6 col-lg-2">
                        <label class="form-label" for="browse-availability">Availability</label>
                        <select id="browse-availability" name="availability" class="form-select">
                            <option value="">Any</option>
                            <?php foreach ($allowedAvailability as $option): ?>
                                <option value="<?php echo e($option); ?>"
                                    <?php echo $availability === $option ? 'selected' : ''; ?>>
                                    <?php echo e($option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-6 col-lg-2">
                        <label class="form-label" for="browse-sort">Sort</label>
                        <select id="browse-sort" name="sort" class="form-select">
                            <?php foreach ($sortLabels as $value => $label): ?>
                                <option value="<?php echo e($value); ?>"
                                    <?php echo $sort === $value ? 'selected' : ''; ?>>
                                    <?php echo e($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-6 col-lg-3">
                        <label class="form-label" for="browse-min">Min price / day</label>
                        <input type="number" id="browse-min" name="min_price" class="form-control"
                            min="0" max="99999999.99" step="0.01"
                            value="<?php echo e($minPriceRaw); ?>">
                    </div>

                    <div class="col-6 col-lg-3">
                        <label class="form-label" for="browse-max">Max price / day</label>
                        <input type="number" id="browse-max" name="max_price" class="form-control"
                            min="0" max="99999999.99" step="0.01"
                            value="<?php echo e($maxPriceRaw); ?>">
                    </div>

                    <div class="col-12 col-lg-6 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <?php if ($hasFilters): ?>
                            <a href="browse.php" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>

                </div>
            </form>
        </div>

        <div class="bb-results-bar mb-3">
            <?php
            $start = $offset + 1;
            $end   = min($offset + count($products), $totalProducts);
            ?>
            <p class="bb-results-count">
                Showing <?php echo $start; ?>–<?php echo $end; ?> of <?php echo $totalProducts; ?> product<?php echo $totalProducts === 1 ? '' : 's'; ?>.
            </p>
            <?php if ($chips !== []): ?>
                <div class="bb-active-filters">
                    <span class="text-muted small">Active filters:</span>
                    <?php foreach ($chips as $chip): ?>
                        <a href="<?php echo e($chip['remove']); ?>"
                            class="badge rounded-pill text-bg-secondary text-decoration-none py-2 px-3">
                            <?php echo e($chip['label']); ?> &times;
                        </a>
                    <?php endforeach; ?>
                    <a href="browse.php" class="bb-clear-all btn btn-link mt-2">Clear All</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4">

            <?php if ($products !== []): ?>

                <?php foreach ($products as $product): ?>

                    <div class="col-6 col-md-4 col-lg-3">
                        <?php echo render_product_card($product); ?>
                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="bb-empty-state">
                        <h3>No products match your filters</h3>
                        <p>Try a different search, choose another category or area, or clear your filters.</p>
                        <a href="browse.php" class="btn btn-outline-primary">Clear filters</a>
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Product pages" class="mt-3">
                <ul class="pagination justify-content-center">

                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $page <= 1 ? '#' : e($pageUrl($page - 1)); ?>">
                            Previous
                        </a>
                    </li>

                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    ?>

                    <?php if ($startPage > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo e($pageUrl(1)); ?>">1</a>
                        </li>
                        <?php if ($startPage > 2): ?>
                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
                        <li class="page-item <?php echo $pageNumber === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo e($pageUrl($pageNumber)); ?>">
                                <?php echo $pageNumber; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                        <?php endif; ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo e($pageUrl($totalPages)); ?>">
                                <?php echo $totalPages; ?>
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $page >= $totalPages ? '#' : e($pageUrl($page + 1)); ?>">
                            Next
                        </a>
                    </li>

                </ul>
            </nav>
        <?php endif; ?>

    </div>

    <?php render_footer(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>

</html>
