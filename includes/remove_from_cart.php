<?php
require_once dirname(__DIR__) . '/config/constant.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/classes/Cart.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to modify your cart']);
    exit;
}

// Validate request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Sanitize input
$product_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit;
}

$cart = new Cart();
$user_id = $_SESSION['user']['id'];

try {
    // Remove from database
    $success = $cart->removeItem($user_id, $product_id);
    
    if ($success) {
        // Remove from session
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
        }
        echo json_encode(['success' => true]);
    } else {
        throw new Exception("Failed to remove item");
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
exit;
?>