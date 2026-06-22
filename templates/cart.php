<?php
require_once dirname(__DIR__) . '/config/constant.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/classes/Cart.php';
require_once BASE_PATH . '/classes/Product.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not authenticated
if (!isset($_SESSION['user']['id'])) {
    header("Location: " . BASE_URL . "/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$cart = new Cart();
$product = new Product();
$userId = $_SESSION['user']['id'];

// Get cart items with full product details
$cartItems = $cart->getUserCartWithProducts($userId);

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = $subtotal > 50 ? 0 : 5.99; // Example shipping calculation
$total = $subtotal + $shipping;

$pageTitle = "Shopping Cart";
require_once BASE_PATH . '/templates/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Your Shopping Cart</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($cartItems)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                            <h4>Your cart is empty</h4>
                            <p class="text-muted">You haven't added any items to your cart yet.</p>
                            <a href="<?= BASE_URL ?>/products.php" class="btn btn-primary mt-3">
                                <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th style="width: 45%">Product</th>
                                        <th style="width: 15%">Price</th>
                                        <th style="width: 20%">Quantity</th>
                                        <th style="width: 15%">Total</th>
                                        <th style="width: 5%"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cartItems as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?= BASE_URL ?>/assets/images/products/<?= escape($item['image'] ?? 'placeholder.jpg') ?>" 
                                                         class="img-fluid rounded" 
                                                         style="width: 80px; height: 80px; object-fit: cover;" 
                                                         alt="<?= escape($item['name']) ?>">
                                                    <div class="ms-3">
                                                        <h6 class="mb-0"><?= escape($item['name']) ?></h6>
                                                        <small class="text-muted">SKU: PROD-<?= str_pad($item['id'], 4, '0', STR_PAD_LEFT) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>$<?= number_format($item['price'], 2) ?></td>
                                            <td>
                                                <form method="post" action="<?= BASE_URL ?>/includes/update_cart.php" class="d-flex">
                                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                                    <div class="input-group" style="width: 120px;">
                                                        <input type="number" 
                                                               name="quantity" 
                                                               class="form-control text-center" 
                                                               value="<?= $item['quantity'] ?>" 
                                                               min="1" 
                                                               max="<?= $item['stock_quantity'] ?>">
                                                        <button type="submit" class="btn btn-outline-primary btn-sm">
                                                            <i class="fas fa-sync-alt"></i>
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                            <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                            <td>
                                                <form method="post" action="<?= BASE_URL ?>/includes/remove_from_cart.php">
                                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                                    <button type="submit" class="btn btn-link text-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($cartItems)): ?>
                <div class="d-flex justify-content-between mb-4">
                    <a href="<?= BASE_URL ?>/products.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                    </a>
                    <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-primary">
                        Proceed to Checkout <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span>Subtotal</span>
                        <span>$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Shipping</span>
                        <span>$<?= number_format($shipping, 2) ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold">
                        <span>Total</span>
                        <span>$<?= number_format($total, 2) ?></span>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-body">
                    <h6 class="mb-3">Apply Promo Code</h6>
                    <form>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" placeholder="Promo code">
                            <button class="btn btn-outline-secondary" type="button">Apply</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <h6 class="mb-3">Need Help?</h6>
                    <p class="small text-muted">Contact our customer support for assistance with your order.</p>
                    <a href="<?= BASE_URL ?>/contact.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-headset me-2"></i>Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>