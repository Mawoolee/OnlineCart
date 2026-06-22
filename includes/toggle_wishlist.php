<?php
require_once dirname(__DIR__) . '/config/constant.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/classes/Wishlist.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']['id'])) {
    $_SESSION['error'] = 'Please login to manage your wishlist';
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

if (!isset($_POST['product_id']) || !is_numeric($_POST['product_id'])) {
    $_SESSION['error'] = 'Invalid product';
    header("Location: " . ($_POST['redirect'] ?? BASE_URL . "/products.php"));
    exit;
}

$userId = $_SESSION['user']['id'];
$productId = (int)$_POST['product_id'];

$wishlist = new Wishlist();

// Check if product is already in wishlist
if ($wishlist->isInWishlist($userId, $productId)) {
    // Remove from wishlist
    if ($wishlist->removeFromWishlist($userId, $productId)) {
        $_SESSION['message'] = 'Product removed from your wishlist';
    } else {
        $_SESSION['error'] = 'Failed to remove product from wishlist';
    }
} else {
    // Add to wishlist
    if ($wishlist->addToWishlist($userId, $productId)) {
        $_SESSION['message'] = 'Product added to your wishlist';
    } else {
        $_SESSION['error'] = 'Failed to add product to wishlist';
    }
}

header("Location: " . ($_POST['redirect'] ?? BASE_URL . "/wishlist.php"));
exit;