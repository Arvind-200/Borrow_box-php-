<?php

declare(strict_types=1);

const PRODUCT_CATEGORIES = ['Tools', 'Electronics', 'Books', 'Sports', 'Other'];
const PRODUCT_CONDITIONS = ['New', 'Like New', 'Good', 'Used'];
const PRODUCT_AVAILABILITIES = ['Available', 'Not Available'];
const PRODUCT_IMAGE_MAX_BYTES = 5242880;
const PRODUCT_ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', '7200');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

start_secure_session();

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(string $redirectPath = 'login.php?msg=csrf'): void
{
    $submitted = $_POST['csrf_token'] ?? '';

    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        redirect($redirectPath);
    }
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// ============================================================
// Indian State–City Data Source (Task 2)
// ============================================================
// Single source of truth for Indian State/UT and city validation.
// Used by registration, profile editing, and product listing location validation.
// Pure PHP; no API, no Composer package, no external dependency.
// Easy to extend: add new states/cities to the arrays below.

// 28 Indian States + 8 Union Territories with recognized cities/towns.
// Spelling matches central government convention; comparison is case-insensitive
// and trimmed before validation.
$indianLocations = [
    'Andhra Pradesh' => [
        'Amravati', 'Visakhapatnam', 'Vijayawada', 'Tirupati', 'Nellore'
    ],
    'Arunachal Pradesh' => [
        'Itanagar', 'Tawang', 'Ziro'
    ],
    'Assam' => [
        'Guwahati', 'Silchar', 'Dispur', 'Jorhat', 'Nagaon'
    ],
    'Bihar' => [
        'Patna', 'Gaya', 'Bhagalpur', 'Muzaffarpur', 'Patna'
    ],
    'Chhattisgarh' => [
        'Raipur', 'Bilaspur', 'Bilaspur', 'Brahmapur'
    ],
    'Goa' => [
        'Panaji', 'Margao', 'Vasco-da-Gama'
    ],
    'Gujarat' => [
        'Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Jamnagar'
    ],
    'Haryana' => [
        'Chandigarh', 'Faridabad', 'Gurgaon', 'Hisar', 'Panipat'
    ],
    'Himachal Pradesh' => [
        'Shimla', 'Manali', 'Dharamshala', 'Solan'
    ],
    'Jharkhand' => [
        'Ranchi', 'Jamshedpur', 'Dhanbad', 'Gaya'
    ],
    'Karnataka' => [
        'Bengaluru', 'Mysuru', 'Mangaluru', 'Hubballi', 'Belagavi'
    ],
    'Kerala' => [
        'Thiruvananthapuram', 'Kochi', 'Kozhikode', 'Kollam', 'Kasaragod'
    ],
    'Madhya Pradesh' => [
        'Bhopal', 'Indore', 'Gwalior', 'Jabalpur', 'Ujjain'
    ],
    'Maharashtra' => [
        'Mumbai', 'Pune', 'Nagpur', 'Nashik', 'Nanded', 'Nandurbar'
    ],
    'Manipur' => [
        'Imphal', 'Kangpokpi', 'Churachandpur'
    ],
    'Meghalaya' => [
        'Shillong', 'Tura', 'Williamnagar'
    ],
    'Mizoram' => [
        'Aizawl', 'Lunglei', 'Champhai'
    ],
    'Nagaland' => [
        'Kohima', 'Dimapur', 'Mokokchung'
    ],
    'Odisha' => [
        'Bhubaneswar', 'Cuttack', 'Rourkela', 'Berhampur', 'Puri'
    ],
    'Punjab' => [
        'Chandigarh', 'Ludhiana', 'Amritsar', 'Jalandhar', 'Patiala'
    ],
    'Rajasthan' => [
        'Jaipur', 'Jodhpur', 'Kota', 'Udaipur', 'Bikaner'
    ],
    'Sikkim' => [
        'Gangtok', 'Mangan', 'Lachung'
    ],
    'Tamil Nadu' => [
        'Chennai', 'Coimbatore', 'Madurai', 'Trichy', 'Salem'
    ],
    'Telangana' => [
        'Hyderabad', 'Warangal', 'Karimnagar', 'Nizamabad'
    ],
    'Tripura' => [
        'Agartala', 'Udaipur', 'Dharmanagar'
    ],
    'Uttar Pradesh' => [
        'Lucknow', 'Kanpur', 'Varanasi', 'Allahabad', 'Ghaziabad'
    ],
    'Uttarakhand' => [
        'Dehradun', 'Haridwar', 'Rishikesh', 'Kotdwar', 'Haldwani'
    ],
    'West Bengal' => [
        'Kolkata', 'Howrah', 'Durgapur', 'Siliguri', 'Asansol'
    ],
    // Union Territories
    'Andaman and Nicobar Islands' => [
        'Port Blair', 'Mayabunder', 'Car Nicobar'
    ],
    'Chandigarh' => [
        'Chandigarh'
    ],
    'Dadra and Nagar Haveli and Daman and Diu' => [
        'Silvassa', 'Daman', 'Diu'
    ],
    'Delhi' => [
        'New Delhi', 'Old Delhi', 'Delhi'
    ],
    'Jammu and Kashmir' => [
        'Srinagar', 'Jammu', 'Baramulla'
    ],
    'Ladakh' => [
        'Leh', 'Kargil'
    ],
    'Lakshadweep' => [
        'Kavaratti', 'Minicoy'
    ],
    'Puducherry' => [
        'Puducherry', 'Karaikal', 'Mahe', 'Yanam'
    ],
];

// Returns the complete $indianLocations array.
function get_indian_locations(): array
{
    global $indianLocations;
    return $indianLocations;
}

// Checks that the State/UT exists and that the City belongs to the selected State/UT.
// Whitespace is trimmed before comparison. Returns false if state is unknown
// or city does not belong to that state.
function is_valid_indian_location(string $state, string $city): bool
{
    $state = trim($state);
    $city = trim($city);

    $locations = get_indian_locations();
    if (!isset($locations[$state])) {
        return false;
    }

    $validCities = $locations[$state];
    foreach ($validCities as $validCity) {
        if (stripos($validCity, $city) !== false) {
            return true;
        }
    }

    return false;
}

// Returns State/UT names for dropdowns.
function get_indian_states(): array
{
    return array_keys(get_indian_locations());
}

// Returns cities for the selected State/UT.
// Returns an empty array for an unknown state.
function get_indian_cities(string $state): array
{
    $locations = get_indian_locations();
    return $locations[$state] ?? [];
}

// Returns the category list of published and active products.
function public_categories(PDO $pdo): array
{
    $statement = $pdo->query(
        "SELECT category, COUNT(*) AS product_count
         FROM products
         WHERE is_published = 1 AND moderation_status = 'active'
         GROUP BY category
         ORDER BY category ASC"
    );

    return $statement->fetchAll();
}

// Returns the location list of published and active products.
function public_locations(PDO $pdo): array
{
    $statement = $pdo->query(
        "SELECT location, COUNT(*) AS product_count
         FROM products
         WHERE is_published = 1 AND moderation_status = 'active'
         GROUP BY location
         ORDER BY location ASC"
    );

    return $statement->fetchAll();
}

// If the current user is not logged in, redirect to login.
function require_login(): void
{
    if (current_user_id() <= 0) {
        redirect('login.php?msg=f1');
    }
}

// Returns the current user ID, or 0 if not logged in.
function current_user_id(): int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}
// ============================================================
// End of Indian State–City Data Source (Task 2)
// ============================================================

function rate_limit_directory(): string
{
    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'rate_limits';

    if (!is_dir($directory)) {
        mkdir($directory, 0700, true);
    }

    return $directory;
}

function rate_limit_file(string $bucket, string $identifier): string
{
    $safeBucket = preg_replace('/[^a-z0-9_]/i', '', $bucket) ?: 'default';

    return rate_limit_directory() . DIRECTORY_SEPARATOR . $safeBucket . '_' . sha1($identifier) . '.json';
}

function rate_limit_count(string $bucket, string $identifier, int $windowSeconds): int
{
    $file = rate_limit_file($bucket, $identifier);

    if (!is_file($file)) {
        return 0;
    }

    $handle = fopen($file, 'r');

    if ($handle === false) {
        return 0;
    }

    $timestamps = [];

    if (flock($handle, LOCK_SH)) {
        $contents = stream_get_contents($handle);
        $decoded = json_decode((string) $contents, true);

        if (is_array($decoded)) {
            $timestamps = array_filter($decoded, 'is_int');
        }

        flock($handle, LOCK_UN);
    }

    fclose($handle);

    $cutoff = time() - $windowSeconds;
    $timestamps = array_filter($timestamps, static fn (int $time): bool => $time >= $cutoff);

    return count($timestamps);
}

function rate_limit_hit(string $bucket, string $identifier, int $windowSeconds): void
{
    $file = rate_limit_file($bucket, $identifier);
    $handle = fopen($file, 'c+');

    if ($handle === false) {
        return;
    }

    if (flock($handle, LOCK_EX)) {
        $contents = stream_get_contents($handle);
        $decoded = json_decode((string) $contents, true);
        $timestamps = is_array($decoded) ? array_filter($decoded, 'is_int') : [];

        $cutoff = time() - $windowSeconds;
        $timestamps = array_filter($timestamps, static fn (int $time): bool => $time >= $cutoff);
        $timestamps[] = time();

        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, (string) json_encode(array_values($timestamps)));
        fflush($handle);

        flock($handle, LOCK_UN);
    }

    fclose($handle);
}

function rate_limit_exceeded(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): bool
{
    return rate_limit_count($bucket, $identifier, $windowSeconds) >= $maxAttempts;
}

function rate_limit_clear(string $bucket, string $identifier): void
{
    $file = rate_limit_file($bucket, $identifier);

    if (is_file($file)) {
        unlink($file);
    }
}

// Returns the URL of a product image.
function product_image_url(?string $image): string
{
    $image = trim((string) $image);

    if ($image === '') {
        return '';
    }

    return 'uploads/' . rawurlencode(basename($image));
}

// Returns a price label for a product.
function product_price_label(mixed $price): string
{
    if ($price === null || $price === '' || !is_numeric($price)) {
        return 'Price not set';
    }

    return 'Rs. ' . number_format((float) $price, 2) . ' / day';
}

// Returns the HTML for a product star rating.
function render_star_rating(float $average, int $count): string
{
    if ($count <= 0) {
        return '';
    }

    $filled = max(0, min(5, (int) round($average)));

    return '<span class="text-warning" aria-hidden="true">'
        . str_repeat('★', $filled) . str_repeat('☆', 5 - $filled)
        . '</span>'
        . '<span class="text-muted small ms-1">' . e(number_format($average, 1)) . ' (' . $count . ')</span>';
}

// Returns a product card HTML string.
function render_product_card(array $product): string
{
    $id = (int) ($product['id'] ?? 0);
    $name = (string) ($product['product_name'] ?? '');
    $category = (string) ($product['category'] ?? '');
    $condition = (string) ($product['product_condition'] ?? '');
    $availability = (string) ($product['availability'] ?? '');
    $location = (string) ($product['location'] ?? '');
    $imageUrl = product_image_url($product['image'] ?? null);
    $priceLabel = product_price_label($product['rent_per_day'] ?? null);
    $ratingHtml = '';

    $reviewCount = (int) ($product['review_count'] ?? 0);

    if ($reviewCount > 0) {
        $ratingHtml = '<div class="bb-product-rating" aria-label="Rated '
            . e(number_format((float) ($product['rating_average'] ?? 0), 1))
            . ' out of 5 from ' . $reviewCount . ' reviews">'
            . render_star_rating((float) ($product['rating_average'] ?? 0), $reviewCount)
            . '</div>';
    }

    $imageHtml = $imageUrl !== ''
        ? '<img src="' . e($imageUrl) . '" class="bb-product-image" alt="' . e($name) . '" loading="lazy">'
        : '<div class="bb-product-image bb-product-image-empty">No Image</div>';

    $availabilityClass = $availability === 'Available'
        ? 'bb-chip bb-chip-available'
        : 'bb-chip bb-chip-muted';

    $tagsHtml = '<div class="bb-product-tags">'
        . '<span class="bb-chip bb-chip-category">' . e($category) . '</span>'
        . ($condition !== '' ? '<span class="bb-chip">' . e($condition) . '</span>' : '')
        . '</div>';

    return '<a href="product_view.php?id=' . $id . '" class="bb-product-card">'
        . '<div class="bb-product-media">'
        . $imageHtml
        . ($availability !== '' ? '<span class="' . $availabilityClass . '">' . e($availability) . '</span>' : '')
        . '</div>'
        . '<div class="bb-product-body">'
        . $tagsHtml
        . '<h3 class="bb-product-title">' . e($name) . '</h3>'
        . $ratingHtml
        . ($location !== '' ? '<p class="bb-product-location">' . e($location) . '</p>' : '')
        . '<div class="bb-product-footer"><span class="bb-product-price">' . e($priceLabel) . '</span></div>'
        . '</div>'
        . '</a>';
}
// ============================================================
// End of Indian State–City Data Source (Task 2)
// ============================================================

function product_rating_label(array $product): ?string
{
    $count = (int) ($product['review_count'] ?? 0);

    if ($count <= 0) {
        return null;
    }

    return number_format((float) ($product['rating_average'] ?? 0), 1) . ' (' . $count . ')';
}

function report_reasons(): array
{
    return [
        'prohibited_item' => 'Prohibited or restricted item',
        'fake_listing' => 'Fake listing',
        'scam_fraud' => 'Scam or fraud',
        'wrong_information' => 'Wrong information',
        'offensive_content' => 'Offensive content',
        'duplicate_listing' => 'Duplicate listing',
        'other' => 'Other',
    ];
}

function render_report_form(string $targetType, int $targetId, int $productId, string $summary, string $anchor = ''): string
{
    $options = '';

    foreach (report_reasons() as $value => $label) {
        $options .= '<option value="' . e($value) . '">' . e($label) . '</option>';
    }

    $anchorField = $anchor !== ''
        ? '<input type="hidden" name="anchor" value="' . e($anchor) . '">'
        : '';

    return '<details class="bb-report mt-3">'
        . '<summary class="text-muted small">' . e($summary) . '</summary>'
        . '<form action="process_report.php" method="post" class="mt-2">'
        . csrf_field()
        . '<input type="hidden" name="target_type" value="' . e($targetType) . '">'
        . '<input type="hidden" name="target_id" value="' . $targetId . '">'
        . '<input type="hidden" name="product_id" value="' . $productId . '">'
        . $anchorField
        . '<label class="form-label small mb-1">Reason'
        . '<select name="reason" class="form-select form-select-sm mb-2" required>'
        . '<option value="">Choose a reason</option>' . $options . '</select></label>'
        . '<label class="form-label small mb-1">Details (optional)'
        . '<textarea name="description" class="form-control form-control-sm mb-2" rows="2" maxlength="1000"></textarea></label>'
        . '<button type="submit" class="btn btn-outline-danger btn-sm">Submit report</button>'
        . '</form></details>';
}

function require_active_user(PDO $pdo): int
{
    $userId = current_user_id();

    if ($userId <= 0) {
        redirect('login.php?msg=f1');
    }

    $statement = $pdo->prepare("SELECT status FROM users WHERE id = ? LIMIT 1");
    $statement->execute([$userId]);
    $status = $statement->fetchColumn();

    if ($status === false) {
        $_SESSION = [];
        session_destroy();
        redirect('login.php?msg=f1');
    }

    if ((string) $status !== 'active') {
        redirect('login.php?msg=blocked');
    }

    return $userId;
}

function require_admin(PDO $pdo): int
{
    $userId = require_active_user($pdo);

    $statement = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $statement->execute([$userId]);
    $role = $statement->fetchColumn();

    if ((string) $role !== 'admin') {
        http_response_code(403);
        redirect('home.php?msg=forbidden');
    }

    return $userId;
}

function find_product(PDO $pdo, int $productId): ?array
{
    if ($productId <= 0) {
        return null;
    }

    $statement = $pdo->prepare(
        "SELECT id, user_id, product_name, category, product_condition, rent_per_day,
                description, availability, location, image, is_published, moderation_status, created_at
         FROM products
         WHERE id = ?
         LIMIT 1"
    );
    $statement->execute([$productId]);
    $product = $statement->fetch();

    return $product ?: null;
}

function require_owned_product(PDO $pdo, int $productId, int $userId): array
{
    $product = find_product($pdo, $productId);

    if ($product === null) {
        redirect('product_list.php?msg=notfound');
    }

    if ((int) $product['user_id'] !== $userId) {
        redirect('product_list.php?msg=forbidden');
    }

    return $product;
}

function validate_product_input(array $input): array
{
    $data = [
        'product_name' => trim((string) ($input['product_name'] ?? '')),
        'category' => trim((string) ($input['category'] ?? '')),
        'product_condition' => trim((string) ($input['product_condition'] ?? '')),
        'description' => trim((string) ($input['description'] ?? '')),
        'availability' => trim((string) ($input['availability'] ?? '')),
        'location' => trim((string) ($input['location'] ?? '')),
        'rent_per_day' => null,
        'is_published' => (int) ($input['is_published'] ?? 0) === 1 ? 1 : 0,
    ];

    $errors = [];

    if ($data['product_name'] === '' || mb_strlen($data['product_name']) > 100) {
        $errors[] = 'Product name is required and must be 100 characters or fewer.';
    }

    if (!in_array($data['category'], PRODUCT_CATEGORIES, true)) {
        $errors[] = 'Please choose a valid category.';
    }

    if (!in_array($data['product_condition'], PRODUCT_CONDITIONS, true)) {
        $errors[] = 'Please choose a valid condition.';
    }

    if ($data['description'] === '' || mb_strlen($data['description']) > 5000) {
        $errors[] = 'Description is required and must be 5000 characters or fewer.';
    }

    if (!in_array($data['availability'], PRODUCT_AVAILABILITIES, true)) {
        $errors[] = 'Please choose a valid availability status.';
    }

    if ($data['location'] === '' || mb_strlen($data['location']) > 150) {
        $errors[] = 'Pickup location is required and must be 150 characters or fewer.';
    }

    $priceRaw = trim((string) ($input['rent_per_day'] ?? ''));

    if ($priceRaw !== '') {
        if (!is_numeric($priceRaw) || (float) $priceRaw < 0 || (float) $priceRaw > 99999999.99) {
            $errors[] = 'Daily price must be a number between 0 and 99999999.99.';
        } else {
            $data['rent_per_day'] = $priceRaw;
        }
    }

    return [$data, $errors];
}

function store_product_image(array $file, array &$errors): ?string
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        $errors[] = 'Product image must be 5 MB or smaller.';
        return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = 'Product image upload failed. Please try again.';
        return null;
    }

    if ((int) ($file['size'] ?? 0) > PRODUCT_IMAGE_MAX_BYTES) {
        $errors[] = 'Product image must be 5 MB or smaller.';
        return null;
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');

    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        $errors[] = 'Product image upload failed. Please try again.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmpPath);
    $imageInfo = @getimagesize($tmpPath);

    if (!is_string($mimeType) || !isset(PRODUCT_ALLOWED_MIME[$mimeType])) {
        $errors[] = 'Product image must be a JPG, PNG, GIF, or WebP file.';
        return null;
    }

    if ($imageInfo === false) {
        $errors[] = 'Product image must be a valid image file.';
        return null;
    }

    $uploadsDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';

    if (!is_dir($uploadsDirectory)) {
        mkdir($uploadsDirectory, 0755, true);
    }

    $imageName = bin2hex(random_bytes(8)) . '.' . PRODUCT_ALLOWED_MIME[$mimeType];
    $destination = $uploadsDirectory . DIRECTORY_SEPARATOR . $imageName;

    if (!move_uploaded_file($tmpPath, $destination)) {
        error_log('Product image upload failed while moving file.');
        $errors[] = 'Product image could not be saved. Please try again.';
        return null;
    }

    return $imageName;
}

function delete_product_image(?string $image): void
{
    $safeName = basename(trim((string) $image));

    if ($safeName === '' || $safeName === '.htaccess') {
        return;
    }

    $path = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeName;

    if (is_file($path)) {
        @unlink($path);
    }
}

function list_user_products(PDO $pdo, int $userId, string $status = 'all'): array
{
    $sql = "SELECT id, user_id, product_name, category, product_condition, description,
                   availability, location, image, rent_per_day, is_published, moderation_status
            FROM products
            WHERE user_id = ?";
    $params = [$userId];

    if ($status === 'published') {
        $sql .= " AND is_published = 1";
    } elseif ($status === 'draft') {
        $sql .= " AND is_published = 0";
    }

    $sql .= " ORDER BY id DESC";

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function setflash(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}

function getflash(string $type = ''): ?string
{
    $key = $type !== '' ? 'flash_' . $type : 'flash';
    if (isset($_SESSION[$key])) {
        $value = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $value;
    }
    return null;
}

function render_footer(): void
{
    $year = date('Y');
    $logoText = 'BorrowBox';
    $tagline = 'Borrow what you need. Share what you have.';
    $isLoggedIn = current_user_id() > 0;
    $ctaTitle = $isLoggedIn ? 'List an Item' : 'Join BorrowBox';
    $ctaText = $isLoggedIn ? 'List an Item' : 'Create Account';
    $ctaLink = $isLoggedIn ? 'product_add.php' : 'regi.php';
    $ctaDescription = $isLoggedIn
        ? 'Share an item with your community and earn from what you already own.'
        : 'Create your free account and start sharing items with your community today.';
    $aboutTitle = 'About BorrowBox';
    $aboutText = 'BorrowBox lets you borrow and share items with your local community.';
    $waveSvg = '<svg view="0 0 100 20" preserveAspectRatio="none" fill="var(--bb-primary)" d="M0 10 Q50 -10 100 10 L100 20 L0 20 Z" />';

    echo '<footer class="bb-footer">
        <div class="container bb-footer-inner">
            <div class="bb-footer-grid">
                <!-- Left column: Brand -->
                <div class="bb-footer-column bb-footer-brand-column">
                    <a class="bb-footer-logo" href="home.php">
                        ' . $logoText . '
                    </a>
                    <p>' . $tagline . '</p>
                </div>

                <!-- Center column: Role-based CTA -->
                <div class="bb-footer-column bb-footer-cta-column">
                    <h2>' . $ctaTitle . '</h2>
                    <p>' . $ctaDescription . '</p>
                    <a href="' . $ctaLink . '" class="btn btn-primary mt-3">' . $ctaText . '</a>
                </div>

                <!-- Right column: About BorrowBox -->
                <div class="bb-footer-column bb-footer-about-column">
                    <h3>' . $aboutTitle . '</h3>
                    <p>' . $aboutText . '</p>
                </div>
            </div>
        </div>
        <div class="bb-footer-wave">
            ' . $waveSvg . '
        </div>
        <div class="container bb-footer-base">
            <span>&copy; ' . $year . ' BorrowBox</span>
            <span>Local borrowing, made simple.</span>
        </div>
    </footer>';
}

function render_admin_shell_start(string $active): void
{
    $userName = e((string) ($_SESSION['user_name'] ?? 'Admin'));
    $usersActive = $active === 'users' ? ' active' : '';
    $reportsActive = $active === 'reports' ? ' active' : '';
    $csrf = csrf_field();

    echo <<<HTML
<div class="bb-admin">
    <aside class="bb-admin-sidebar">
        <a class="bb-admin-brand" href="admin_users.php">
            <span class="bb-admin-brand-mark">BB</span>
            <span>
                <strong>BorrowBox</strong>
                <small>Admin Console</small>
            </span>
        </a>
        <nav class="bb-admin-nav" aria-label="Admin sections">
            <a class="bb-admin-link{$usersActive}" href="admin_users.php">
                <span class="bb-admin-link-icon" aria-hidden="true">U</span> Users
            </a>
            <a class="bb-admin-link{$reportsActive}" href="admin_reports.php">
                <span class="bb-admin-link-icon" aria-hidden="true">R</span> Reports
            </a>
            <a class="bb-admin-link" href="home.php">
                <span class="bb-admin-link-icon" aria-hidden="true">S</span> View site
            </a>
        </nav>
        <div class="bb-admin-user">
            <div>
                <span>Signed in as</span>
                <strong>{$userName}</strong>
            </div>
            <form action="logout.php" method="post">
                {$csrf}
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Logout</button>
            </form>
        </div>
    </aside>
    <div class="bb-admin-main">
        <header class="bb-admin-topbar">
            <span class="bb-admin-topbar-title">Admin Console</span>
            <a href="home.php" class="btn btn-outline-secondary btn-sm">Back to storefront</a>
        </header>
        <main class="bb-admin-content">
HTML;
}

function render_admin_shell_end(): void
{
    echo <<<HTML
        </main>
    </div>
</div>
HTML;
}