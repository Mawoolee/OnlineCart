<?php
require_once dirname(__DIR__) . '/config/constant.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/classes/Cart.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure the cart array exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Check if user is logged in
if (!isset($_SESSION['user']['id'])) {
    $_SESSION['redirect_url'] = $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php';
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

// Validate and process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['quantity'])) {
    // Sanitize and validate input
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if (!$product_id || !$quantity) {
        $_SESSION['flash_message'] = "Invalid product or quantity";
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php'));
        exit;
    }

    $cart = new Cart();
    $user_id = $_SESSION['user']['id'];

    try {
        // Get product details
        $productDetails = $cart->getProductDetails($product_id);

        if (!$productDetails) {
            $_SESSION['flash_message'] = "Product not found.";
            header("Location: " . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php'));
            exit;
        }

        // Check if item exists in session-based cart
        if (isset($_SESSION['cart'][$product_id])) {
            // Update quantity if item exists
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
            $message = "Cart item quantity updated!";
        } else {
            // Add new item
            $_SESSION['cart'][$product_id] = [
                'id' => $product_id,
                'name' => $productDetails['name'],
                'price' => $productDetails['price'],
                'quantity' => $quantity,
            ];
            $message = "Item added to cart!";
        }

        // NEW: Save to database cart
        $cart->saveToDatabase($user_id, $product_id, $_SESSION['cart'][$product_id]['quantity']);

        $_SESSION['flash_message'] = $message;

        // Debugging: Print session data before redirection
        if (isset($_POST['debug'])) {
            echo "<pre>";
            print_r($_SESSION['cart']);
            echo "</pre>";
            exit;
        }

        // Redirect back to the previous page
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php'));
        exit;

    } catch (Exception $e) {
        $_SESSION['flash_message'] = "Error: " . $e->getMessage();
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/products.php'));
        exit;
    }
} else {
    $_SESSION['flash_message'] = "Invalid request";
    header("Location: " . BASE_URL . "/products.php");
    exit;
}