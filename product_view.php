<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/Models/Review.php';
require_once __DIR__ . '/app/Core/Service.php';
require_once __DIR__ . '/app/Services/ReviewService.php';
require_once __DIR__ . '/app/Validators/ReviewValidator.php';

use App\Services\ReviewService;

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$productId = ($productId !== false && $productId > 0) ? (int) $productId : 0;

$product = null;
$relatedProducts = [];
$msg = (string) ($_GET['msg'] ?? '');

if ($productId > 0) {
    try {
        $statement = $pdo->prepare(
            "SELECT p.id, p.user_id, p.product_name, p.category, p.product_condition,
                    p.description, p.availability, p.location, p.created_at, p.image,
                    p.rent_per_day, p.rating_average, p.review_count,
                    u.name AS owner_name, u.location AS owner_location,
                    u.created_at AS owner_since,
                    u.rating_average AS owner_rating_average, u.review_count AS owner_review_count
             FROM products p
             INNER JOIN users u ON u.id = p.user_id
             WHERE p.id = ?
               AND p.is_published = 1
               AND p.moderation_status = 'active'
             LIMIT 1"
        );
        $statement->execute([$productId]);
        $product = $statement->fetch() ?: null;

        if ($product) {
            $relatedStatement = $pdo->prepare(
                "SELECT id, user_id, product_name, category, product_condition, description,
                        availability, location, created_at, image, rent_per_day,
                        rating_average, review_count
                 FROM products
                 WHERE category = ?
                   AND id <> ?
                 AND is_published = 1
                 AND moderation_status = 'active'
                 ORDER BY created_at DESC, id DESC
                 LIMIT 4"
            );
            $relatedStatement->execute([$product['category'], $productId]);
            $relatedProducts = $relatedStatement->fetchAll();
        }
    } catch (PDOException $exception) {
        error_log("Product view load failed: " . $exception->getMessage());
    }
}

if (!$product) {
    http_response_code(404);
}

$isOwner = $product !== null && current_user_id() === (int) $product['user_id'];
$isAvailable = $product !== null && (string) ($product['availability'] ?? '') === 'Available';
$imageUrl = $product !== null ? product_image_url($product['image'] ?? null) : '';
$ownerSince = ($product && !empty($product['owner_since']))
    ? date('M Y', strtotime((string) $product['owner_since']))
    : '';

$reviewService = new ReviewService();
$reviewSummary = ['average' => 0.0, 'count' => 0];
$reviewPager = ['reviews' => [], 'total' => 0, 'page' => 1, 'per_page' => 5, 'total_pages' => 0];
$canReview = false;
$reviewableRequest = null;
$myReview = null;

if ($product) {
    $reviewSummary = $reviewService->getProductSummary($pdo, $productId);
    $reviewPager = $reviewService->getProductReviews(
        $pdo,
        $productId,
        max(1, (int) ($_GET['review_page'] ?? 1)),
        5
    );

    $currentUserId = current_user_id();

    if ($currentUserId > 0 && !$isOwner) {
        $requestedReviewId = (int) ($_GET['review_request'] ?? 0);

        if ($requestedReviewId > 0) {
            $reviewableRequest = $reviewService->findReviewableRequestById(
                $pdo,
                $requestedReviewId,
                $productId,
                $currentUserId
            );
        }

        if ($reviewableRequest === null) {
            $reviewableRequest = $reviewService->findReviewableRequest($pdo, $productId, $currentUserId);
        }

        if ($reviewableRequest !== null) {
            $myReview = $reviewService->findExistingReview($pdo, (int) $reviewableRequest['id'], $currentUserId);
            $canReview = $myReview === null;
        }
    }
}

$canBorrow = false;
$borrowRequestStatus = null;
$existingRequestId = null;
$requestMessage = null;

if (! $isOwner && current_user_id() > 0) {
    $userId = current_user_id();

    // Check for existing borrow request using the borrow_requests table
    $stmt = $pdo->prepare(
        "SELECT id, status, message, created_at FROM borrow_requests
         WHERE product_id = ? AND borrower_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT 1"
    );
    $stmt->execute([$productId, $userId]);
    $existingRequest = $stmt->fetch();

    if ($existingRequest) {
        $borrowRequestStatus = (string) $existingRequest['status'];
        $existingRequestId = (int) $existingRequest['id'];
        $requestMessage = $existingRequest['message'] ?? '';

        if ($borrowRequestStatus === 'Accepted') {
            $canBorrow = false;
            $msg = 'request_accepted';
        } elseif ($borrowRequestStatus === 'Pending') {
            $canBorrow = false; // Already have pending request
            $msg = 'request_exists';
        } elseif ($borrowRequestStatus === 'Rejected') {
            // Can potentially request again
            $canBorrow = true;
        } elseif ($borrowRequestStatus === 'Cancelled') {
            // Can potentially request again
            $canBorrow = true;
        } elseif ($borrowRequestStatus === 'Completed') {
            $canBorrow = false;
        }
    } else {
        // No existing request - check if can borrow
        $availabilityStmt = $pdo->prepare(
            "SELECT availability FROM products WHERE id = ? LIMIT 1"
        );
        $availabilityStmt->execute([$productId]);
        $availability = $availabilityStmt->fetchColumn();

        if ($availability === 'Available') {
            // Check self-borrow and other guards
            $productOwner = (int) $product['user_id'];
            $userId = current_user_id();
            if ($userId !== $productOwner) {
                $canBorrow = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product ? e($product['product_name']) . ' | BorrowBox' : 'Product Not Found | BorrowBox'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body>

    <a href="#main-content" class="bb-skip-link">Skip to main content</a>

    <?php include 'header.php'; ?>

    <div class="container mt-4 mb-5" id="main-content">

        <?php if (!$product): ?>

            <div class="text-center py-5">
                <h2 class="mb-3">Product Not Found</h2>
                <p class="text-muted">This listing does not exist or is not publicly available.</p>
                <a href="browse.php" class="btn btn-dark">Browse Products</a>
            </div>

        <?php else: ?>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="home.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="browse.php">Browse</a></li>
                    <li class="breadcrumb-item">
                        <a href="browse.php?category=<?php echo rawurlencode((string) $product['category']); ?>">
                            <?php echo e($product['category']); ?>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <?php echo e($product['product_name']); ?>
                    </li>
                </ol>
            </nav>

            <?php if ($msg !== ''): ?>
                <div class="alert alert-<?php echo match($msg) {
                    'request_sent' => 'success',
                    'review_saved' => 'success',
                    'report_saved' => 'success',
                    'invalid' => 'danger',
                    'bad_dates' => 'danger',
                    'request_exists' => 'danger',
                    'error' => 'danger',
                    default => 'danger',
                }; ?> alert-dismissible fade show mb-3" role="alert">
                    <?php
                    $msgMap = [
                        'request_sent' => 'Your borrow request has been sent to the owner.',
                        'request_accepted' => 'This borrow request has been accepted.',
                        'request_cancelled' => 'This borrow request has been cancelled.',
                        'request_completed' => 'This borrow has been marked as returned.',
                        'invalid' => 'Invalid input. Please check the form.',
                        'bad_dates' => 'End date must be after start date.',
                        'request_exists' => 'A borrow request already exists for this product.',
                        'conflict' => 'That action could not be completed because the request changed. Refresh and try again.',
                        'forbidden' => 'You are not allowed to perform that action.',
                        'not_found' => 'Request not found.',
                        'error' => 'Unable to complete that action. Please try again.',
                        'review_saved' => 'Thank you! Your review has been published.',
                        'review_invalid' => 'Please choose a rating from 1 to 5 and keep the comment under 1000 characters.',
                        'review_conflict' => 'You have already reviewed this borrow.',
                        'review_forbidden' => 'Only the borrower can review a completed borrow.',
                        'review_not_found' => 'That borrow request could not be found.',
                        'review_rate_limited' => 'You have reached the review limit for now. Please try again later.',
                        'review_error' => 'Your review could not be saved. Please try again.',
                        'report_saved' => 'Thank you. Your report has been submitted for review.',
                        'report_conflict' => 'You already have an open report for this item.',
                        'report_forbidden' => 'You cannot report this item.',
                        'report_not_found' => 'That report target could not be found.',
                        'report_invalid' => 'Please choose a valid reason and keep the description under 1000 characters.',
                        'report_rate_limited' => 'You have reached the report limit for now. Please try again later.',
                        'report_error' => 'Your report could not be submitted. Please try again.',
                    ];
                    echo $msgMap[$msg] ?? $msg;
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">

                <div class="col-lg-6">
                    <div class="card p-3">
                        <?php if ($imageUrl !== ''): ?>
                            <img src="<?php echo e($imageUrl); ?>"
                                class="product-detail-image"
                                alt="<?php echo e($product['product_name']); ?>">
                        <?php else: ?>
                            <div class="product-detail-placeholder">No Image</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card p-4 h-100 bb-info-panel">

                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <h1 class="h3 mb-2"><?php echo e($product['product_name']); ?></h1>
                            <span class="badge <?php echo $product['availability'] === 'Available' ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                <?php echo e($product['availability']); ?>
                            </span>
                        </div>

                        <p class="bb-detail-price mb-3">
                            <?php echo e(product_price_label($product['rent_per_day'] ?? null)); ?>
                        </p>

                        <div class="bb-detail-facts">
                            <span class="bb-chip bb-chip-category"><?php echo e($product['category']); ?></span>
                            <span class="bb-chip"><?php echo e($product['product_condition']); ?></span>
                            <span class="bb-chip"><?php echo e($product['location']); ?></span>
                            <span class="bb-chip">Listed <?php echo e(date('d M Y', strtotime((string) $product['created_at']))); ?></span>
                        </div>

                        <h2 class="h5 mt-3">Description</h2>
                        <p class="text-muted"><?php echo nl2br(e($product['description'])); ?></p>

                        <hr>

                        <h2 class="h6">Owner</h2>
                        <p class="mb-1"><strong><?php echo e($product['owner_name']); ?></strong></p>
                        <p class="text-muted mb-1">
                            <?php echo e($product['owner_location'] ?: $product['location']); ?>
                            <?php if ($ownerSince !== ''): ?>
                                &middot; Member since <?php echo e($ownerSince); ?>
                            <?php endif; ?>
                        </p>

                        <h2 class="h6 mt-3">Ratings</h2>
                        <?php if ($reviewSummary['count'] > 0): ?>
                            <p class="mb-1">
                                <?php echo render_star_rating($reviewSummary['average'], $reviewSummary['count']); ?>
                            </p>
                            <p class="text-muted small mb-0">
                                <?php echo (int) $reviewSummary['count']; ?> review<?php echo $reviewSummary['count'] === 1 ? '' : 's'; ?> for this item
                            </p>
                        <?php else: ?>
                            <p class="text-muted mb-0">No ratings yet.</p>
                        <?php endif; ?>
                        <?php if ((int) ($product['owner_review_count'] ?? 0) > 0): ?>
                            <p class="text-muted small mt-2 mb-0">
                                Owner rating:
                                <?php echo render_star_rating((float) $product['owner_rating_average'], (int) $product['owner_review_count']); ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($currentUserId > 0 && $currentUserId !== (int) $product['user_id']): ?>
                            <?php echo render_report_form('user', (int) $product['user_id'], $productId, 'Report this user'); ?>
                        <?php endif; ?>

                        <div class="bb-borrow-panel mt-4">
                            <?php if ($isOwner): ?>
                                <div class="alert alert-info mb-2">This is your listing.</div>
                                <a href="product_list.php" class="btn btn-outline-dark">Manage My Products</a>
                            <?php else: ?>
                                <?php if ($canBorrow): ?>
                                    <h2 class="h6 mb-2">Request to borrow</h2>
                                    <p class="text-muted small mb-3">Choose your dates and send the owner a request. The owner will accept or reject it.</p>
                                    <form action="process_request.php" method="post" class="mb-3">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="create">
                                        <input type="hidden" name="product_id" value="<?php echo (int) $productId; ?>">
                                        
                                        <div class="mb-2">
                                            <label for="start_date" class="form-label">Start Date</label>
                                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                                        </div>
                                        <div class="mb-2">
                                            <label for="end_date" class="form-label">End Date</label>
                                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="message" class="form-label optional">Optional message to owner</label>
                                            <textarea class="form-control" id="message" name="message" rows="3" placeholder="e.g. Need it for a weekend trip."></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">Request to Borrow</button>
                                    </form>
                                <?php elseif ($borrowRequestStatus !== null): ?>
                                    <div class="alert alert-<?php echo match($borrowRequestStatus) {
                                        'Pending' => 'info',
                                        'Accepted' => 'success',
                                        'Rejected' => 'secondary',
                                        'Cancelled' => 'secondary',
                                        'Completed' => 'secondary',
                                        default => 'secondary',
                                    }; ?> mb-3">
                                        <strong><?php echo e($borrowRequestStatus); ?> request</strong>
                                        <?php if ($borrowRequestStatus === 'Pending'): ?>
                                            <span class="text-muted small">Pending approval from owner</span>
                                        <?php elseif ($borrowRequestStatus === 'Accepted'): ?>
                                            <span class="text-muted small">Active borrow in progress</span>
                                        <?php elseif ($borrowRequestStatus === 'Completed'): ?>
                                            <span class="text-muted small">Borrow completed - product returned</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (in_array($borrowRequestStatus, ['Pending', 'Accepted'], true)): ?>
                                        <form action="process_request.php" method="post" class="d-inline mt-2"
                                            onsubmit="return confirm('Cancel this borrow request?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="product_id" value="<?php echo (int) $productId; ?>">
                                            <input type="hidden" name="request_id" value="<?php echo (int) $existingRequestId; ?>">
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="submit" class="btn btn-link text-muted btn-sm">
                                                Cancel request
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php elseif ((string) ($product['availability'] ?? '') !== 'Available'): ?>
                                    <p class="text-muted small mb-0">Currently unavailable.</p>
                                <?php elseif (current_user_id() <= 0): ?>
                                    <h2 class="h6 mb-2">Log in to request this item</h2>
                                    <p class="text-muted small mb-3">Sign in to send a borrow request to the owner.</p>
                                    <a href="login.php" class="btn btn-primary">Login</a>
                                <?php else: ?>
                                    <p class="text-muted small mb-0">Currently unavailable.</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <?php if ($currentUserId > 0 && !$isOwner): ?>
                            <?php echo render_report_form('product', $productId, $productId, 'Report this listing'); ?>
                        <?php endif; ?>

                    </div>
                </div>

            </div>

            <section id="reviews" class="mt-5">
                <h2 class="h4 mb-3">Reviews</h2>

                <?php if ($canReview): ?>
                    <div class="card p-4 mb-4">
                        <h3 class="h6">Leave a review</h3>
                        <p class="text-muted small">This borrow is completed. Share how it went for other borrowers.</p>
                        <form action="process_review.php" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="borrow_request_id" value="<?php echo (int) $reviewableRequest['id']; ?>">
                            <input type="hidden" name="product_id" value="<?php echo (int) $productId; ?>">
                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating</label>
                                <select class="form-select" id="rating" name="rating" required>
                                    <option value="">Choose a rating</option>
                                    <?php for ($score = 5; $score >= 1; $score--): ?>
                                        <option value="<?php echo $score; ?>"><?php echo $score; ?> star<?php echo $score === 1 ? '' : 's'; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="comment" class="form-label">Comment (optional)</label>
                                <textarea class="form-control" id="comment" name="comment" rows="3"
                                          maxlength="1000"
                                          placeholder="How was the item and the handover?"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit review</button>
                        </form>
                    </div>
                <?php elseif ($myReview !== null): ?>
                    <div class="alert alert-success mb-4">
                        You reviewed this borrow with <?php echo (int) $myReview->rating; ?>/5.
                    </div>
                <?php endif; ?>

                <?php if ($reviewPager['reviews'] !== []): ?>
                    <ul class="bb-review-list mb-3">
                        <?php foreach ($reviewPager['reviews'] as $review): ?>
                            <li class="bb-review-card">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <strong><?php echo e($review->reviewer_name ?? 'Borrower'); ?></strong>
                                        <div class="text-warning" aria-hidden="true"><?php echo str_repeat('★', max(1, min(5, $review->rating))); ?></div>
                                        <span class="visually-hidden">Rated <?php echo (int) $review->rating; ?> out of 5</span>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo e(date('d M Y', strtotime($review->created_at))); ?>
                                    </small>
                                </div>
                                <?php if ($review->comment !== null && $review->comment !== ''): ?>
                                    <p class="mb-0 mt-2"><?php echo nl2br(e($review->comment)); ?></p>
                                <?php endif; ?>
                                <?php if ($currentUserId > 0 && $currentUserId !== $review->reviewer_id): ?>
                                    <?php echo render_report_form('review', $review->id, $productId, 'Report this review', 'reviews'); ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if ($reviewPager['total_pages'] > 1): ?>
                        <nav aria-label="Review pages">
                            <ul class="pagination">
                                <li class="page-item <?php echo $reviewPager['page'] <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link"
                                       href="?id=<?php echo (int) $productId; ?>&review_page=<?php echo (int) $reviewPager['page'] - 1; ?>#reviews">
                                        Previous
                                    </a>
                                </li>
                                <li class="page-item disabled">
                                    <span class="page-link">
                                        Page <?php echo (int) $reviewPager['page']; ?> of <?php echo (int) $reviewPager['total_pages']; ?>
                                    </span>
                                </li>
                                <li class="page-item <?php echo $reviewPager['page'] >= $reviewPager['total_pages'] ? 'disabled' : ''; ?>">
                                    <a class="page-link"
                                       href="?id=<?php echo (int) $productId; ?>&review_page=<?php echo (int) $reviewPager['page'] + 1; ?>#reviews">
                                        Next
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted">No reviews yet.</p>
                <?php endif; ?>
            </section>

            <?php if ($relatedProducts !== []): ?>

                <h2 class="h4 mt-5 mb-3">Related Products</h2>

                <div class="row g-4">
                    <?php foreach ($relatedProducts as $related): ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <?php echo render_product_card($related); ?>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

    <?php render_footer(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>