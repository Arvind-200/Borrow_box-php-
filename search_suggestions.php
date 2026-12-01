<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$q = trim((string) ($_GET['q'] ?? ''));

if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}

if (mb_strlen($q) < 2) {
    echo json_encode(['suggestions' => []]);
    exit();
}

$escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
$like = '%' . $escaped . '%';
$suggestions = [];
$seen = [];

try {
    $productStatement = $pdo->prepare(
        "SELECT id, product_name, category
         FROM products
         WHERE is_published = 1
           AND moderation_status = 'active'
           AND (product_name LIKE ? OR category LIKE ?)
         ORDER BY product_name ASC
         LIMIT 8"
    );
    $productStatement->execute([$like, $like]);

    foreach ($productStatement->fetchAll() as $row) {
        $label = (string) $row['product_name'];
        $key = 'product:' . mb_strtolower($label);

        if (isset($seen[$key])) {
            continue;
        }

        $seen[$key] = true;
        $suggestions[] = [
            'label' => $label,
            'type' => 'product',
            'url' => 'product_view.php?id=' . (int) $row['id'],
        ];
    }

    $categoryStatement = $pdo->prepare(
        "SELECT category
         FROM products
         WHERE is_published = 1
           AND moderation_status = 'active'
           AND category LIKE ?
         GROUP BY category
         ORDER BY category ASC
         LIMIT 5"
    );
    $categoryStatement->execute([$like]);

    foreach ($categoryStatement->fetchAll() as $row) {
        $label = (string) $row['category'];
        $key = 'category:' . mb_strtolower($label);

        if (isset($seen[$key])) {
            continue;
        }

        $seen[$key] = true;
        $suggestions[] = [
            'label' => $label,
            'type' => 'category',
            'url' => 'browse.php?category=' . rawurlencode($label),
        ];
    }
} catch (PDOException $exception) {
    error_log("Search suggestions failed: " . $exception->getMessage());
}

echo json_encode(
    ['suggestions' => array_slice($suggestions, 0, 8)],
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);
