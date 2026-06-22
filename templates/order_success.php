<?php
require_once __DIR__ . '/config/constant.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/classes/Order.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAuth();

if (empty($_SESSION['order_success'])) {
    header("Location: " . BASE_URL);
    exit;
}

$orderId = $_SESSION['order_success'];
$order = new Order();
$orderDetails = $order->getOrderById($orderId, $_SESSION['user']['id']);

if (!$orderDetails) {
    $_SESSION['error'] = "Order not found";
    header("Location: " . BASE_URL);
    exit;
}

$pageTitle = "Order Confirmation";
require_once __DIR__ . '/templates/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-check-circle fa-5x text-success"></i>
                    </div>
                    <h1 class="mb-3">Thank You for Your Order!</h1>
                    <p class="lead mb-4">Your order has been placed successfully.</p>
                    
                    <div class="card mb-4">
                        <div class="card-body text-start">
                            <h5 class="card-title">Order Details</h5>
                            <p><strong>Order Number:</strong> #<?= $orderDetails['order_number'] ?></p>
                            <p><strong>Date:</strong> <?= date('F j, Y', strtotime($orderDetails['created_at'])) ?></p>
                            <p><strong>Total:</strong> $<?= number_format($orderDetails['total_amount'], 2) ?></p>
                            <p><strong>Payment Method:</strong> <?= ucfirst(str_replace('_', ' ', $orderDetails['payment_method'])) ?></p>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-center gap-3">
                        <a href="<?= BASE_URL ?>/order_detail.php?id=<?= $orderId ?>" class="btn btn-primary">
                            <i class="fas fa-receipt me-2"></i> View Order Details
                        </a>
                        <a href="<?= BASE_URL ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-home me-2"></i> Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Clear the success message to prevent showing it again on refresh
unset($_SESSION['order_success']);
require_once __DIR__ . '/templates/footer.php';