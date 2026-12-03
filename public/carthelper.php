<?php
/**
 * Shared cart helper.
 * Cart is stored in the session as [product_id => quantity].
 * Include this at the very top of any page (before any output) that
 * needs to read or change the cart.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/** Total number of items in the cart (sum of quantities). */
function cart_count(): int {
    return array_sum($_SESSION['cart']);
}

/** Add a product to the cart, or increase its quantity if already present. */
function cart_add(int $id, int $qty = 1): void {
    $qty = max(1, min(99, $qty));
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] = min(99, $_SESSION['cart'][$id] + $qty);
    } else {
        $_SESSION['cart'][$id] = $qty;
    }
}

/** Set a product's quantity directly. Removes it if qty <= 0. */
function cart_update(int $id, int $qty): void {
    if ($qty <= 0) {
        unset($_SESSION['cart'][$id]);
    } else {
        $_SESSION['cart'][$id] = min(99, $qty);
    }
}

/** Remove a product from the cart entirely. */
function cart_remove(int $id): void {
    unset($_SESSION['cart'][$id]);
}

/** Build a display-ready list of cart line items against the product catalog. */
function cart_items(array $products): array {
    $items = [];
    foreach ($_SESSION['cart'] as $id => $qty) {
        if (!isset($products[$id])) continue;
        $p = $products[$id];
        $price = isset($p['price']) ? (float) $p['price'] : 0.0;
        $items[] = [
            'id'         => $id,
            'name'       => $p['name'] ?? 'Unnamed product',
            'image'      => $p['image'] ?? '',
            'category'   => $p['category'] ?? '',
            'price'      => $price,
            'qty'        => $qty,
            'line_total' => round($price * $qty, 2),
        ];
    }
    return $items;
}

/** Cart subtotal against the product catalog. */
function cart_subtotal(array $products): float {
    $subtotal = 0;
    foreach ($_SESSION['cart'] as $id => $qty) {
        if (isset($products[$id])) {
            $subtotal += $products[$id]['price'] * $qty;
        }
    }
    return round($subtotal, 2);
}
function calculate_totals(PDO $conn, array $products): array
{
    $items = [];
    $subtotal = 0.0;

    foreach ($_SESSION['cart'] ?? [] as $productId => $qty) {
        $productId = (int)$productId;
        $qty = (int)$qty;

        if ($qty <= 0 || !isset($products[$productId])) {
            continue;
        }

        $product = $products[$productId];

        $lineTotal = (float)$product['price'] * $qty;

        $items[] = [
            'id' => $productId,
            'name' => $product['name'],
            'price' => (float)$product['price'],
            'qty' => $qty,
            'line_total' => $lineTotal
        ];

        $subtotal += $lineTotal;
    }

    /*
     * Get the active shipping method.
     * Adjust these column names if your ShippingMethods table
     * uses different names.
     */
    $shippingStmt = $conn->query(
        "SELECT ShippingMethodID, Name, Cost
         FROM ShippingMethods
         WHERE IsActive = 1
         ORDER BY ShippingMethodID
         LIMIT 1"
    );

    $shippingMethod = $shippingStmt->fetch(PDO::FETCH_ASSOC);

    if ($shippingMethod) {
        $shippingMethodId = (int)$shippingMethod['ShippingMethodID'];
        $shippingMethodName = $shippingMethod['Name'];
        $shipping = (float)$shippingMethod['Cost'];
    } else {
        $shippingMethodId = null;
        $shippingMethodName = null;
        $shipping = 0.0;
    }

    $total = round($subtotal + $shipping, 2);

    return [
        'items' => $items,
        'subtotal' => round($subtotal, 2),
        'shipping' => round($shipping, 2),
        'total' => $total,
        'shipping_method_id' => $shippingMethodId,
        'shipping_method_name' => $shippingMethodName
    ];
}
