<?php
/**
 * products_api.php
 * ------------------------------------------------------------------
 * AJAX endpoint: returns the product catalog as JSON.
 * Used by shop.php for client-side filtering/sorting so the catalog
 * no longer has to be embedded inline as JSON on every page load —
 * that approach doesn't scale as the catalog grows.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/products_data.php';

header('Content-Type: application/json');
header('Cache-Control: private, max-age=60');

$jsProducts = [];
foreach ($products as $id => $p) {
    $p['id'] = $id;
    $jsProducts[] = $p;
}

echo json_encode($jsProducts);