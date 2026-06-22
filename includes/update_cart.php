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
    echo json_encode(['success' => false, 'message' => 'Please login to update your cart']);
    exit;
}

// Validate request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'], $_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Sanitize inputs
$product_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if (!$product_id || !$quantity) {
    echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
    exit;
}

$cart = new Cart();
$user_id = $_SESSION['user']['id'];

try {
    // Update in database
    $success = $cart->updateItem($user_id, $product_id, $quantity);
    
    if ($success) {
        // Update in session
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] = $quantity;
        }
        echo json_encode(['success' => true]);
    } else {
        throw new Exception("Failed to update cart");
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
exit;
?>