<?php
require_once __DIR__ . '/config/constant.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Cart.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Address.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAuth();

$cart = new Cart();
$user = new User();
$address = new Address();

// Only include selected items in checkout
$items = [];
$selectedItems = $_SESSION['selected_items'] ?? [];

if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (in_array($item['id'], $selectedItems)) {
            $items[] = $item;
        }
    }
}

// Redirect back to cart if no items selected
if (empty($_SESSION['selected_items'])) {
    header("Location: " . BASE_URL . "/shopping_cart.php");
    exit;
}

// Calculate totals based on selected items only
$subtotal = 0;
foreach ($items as $item) {
    $itemSubtotal = $item['price'] * $item['quantity'];
    $subtotal += $itemSubtotal;
}

$shipping = 30.00; // Flat rate shipping
$taxRate = 0.10; // 10% tax
$tax = $subtotal * $taxRate;
$total = $subtotal + $shipping + $tax;

$userData = $user->getUserById($_SESSION['user']['id']);
$userAddresses = $address->getUserAddresses($_SESSION['user']['id']);

$pageTitle = "Checkout";
require_once __DIR__ . '/templates/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-truck me-2"></i>Shipping Information</h5>
                </div>
                <div class="card-body">
                    <form id="checkoutForm" action="<?= BASE_URL ?>/process_order.php" method="post" onsubmit="return validateCheckoutForm()">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
                        <input type="hidden" name="shipping" value="<?= $shipping ?>">
                        <input type="hidden" name="tax" value="<?= $tax ?>">
                        <input type="hidden" name="total" value="<?= $total ?>">
                        
                        <!-- Shipping address selection (keep existing code) -->
                        <?php if (empty($userAddresses)): ?>
                            <div class="alert alert-info">No addresses found. Please add a shipping address.</div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($userAddresses as $addr): ?>
                                <label class="list-group-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="shipping_address" 
                                               value="<?= $addr['id'] ?>" 
                                               <?= $addr['is_default'] ? 'checked' : '' ?> required>
                                        <div class="form-check-label">
                                            <strong><?= escape($addr['address_type']) ?> Address</strong>
                                            <?php if ($addr['is_default']): ?>
                                                <span class="badge bg-primary ms-2">Default</span>
                                            <?php endif; ?>
                                            <div class="text-muted small">
                                                <?= escape($addr['street_address1']) ?><br>
                                                <?php if (!empty($addr['street_address2'])): ?>
                                                    <?= escape($addr['street_address2']) ?><br>
                                                <?php endif; ?>
                                                <?= escape($addr['city']) ?>, <?= escape($addr['state']) ?> <?= escape($addr['postal_code']) ?><br>
                                                <?= escape($addr['country']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="mt-2">
                            <a href="profile.php?tab=addresses" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-plus me-1"></i> Add New Address
                            </a>
                        </div>
                        
                        <!-- Payment method selection (keep existing code) -->
                        <div class="mb-4">
                            <h6>Payment Method</h6>
                            <div class="list-group">
                                <label class="list-group-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               value="credit_card" checked required>
                                        <div class="form-check-label">
                                            <strong>Credit Card</strong>
                                            <div class="text-muted small">
                                                Pay with Visa, Mastercard, or other credit card
                                            </div>
                                        </div>
                                    </div>
                                </label>
                                <label class="list-group-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               value="paypal">
                                        <div class="form-check-label">
                                            <strong>PayPal</strong>
                                            <div class="text-muted small">
                                                Pay with your PayPal account
                                            </div>
                                        </div>
                                    </div>
                                </label>
                                <label class="list-group-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               value="bank_transfer">
                                        <div class="form-check-label">
                                            <strong>Bank Transfer</strong>
                                            <div class="text-muted small">
                                                Direct bank transfer
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="order_notes" class="form-label">Order Notes (Optional)</label>
                            <textarea class="form-control" id="order_notes" name="order_notes" rows="3" 
                                      placeholder="Special instructions for your order..."></textarea>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Summary</h5>
                </div>
                <div class="card-body">
                    <h6 class="mb-3">Items (<?= count($items) ?>)</h6>
                    
                    <div class="list-group list-group-flush mb-3">
                    <?php foreach ($items as $item): 
                        $itemSubtotal = $item['price'] * $item['quantity'];
                    ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="my-0"><?= htmlspecialchars($item['name']) ?></h6>
                                <small class="text-muted">Qty: <?= $item['quantity'] ?></small>
                            </div>
                            <span class="text-muted">$<?= number_format($itemSubtotal, 2) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                    
                    <table class="table table-sm">
                        <tr>
                            <td>Subtotal</td>
                            <td class="text-end">$<?= number_format($subtotal, 2) ?></td>
                        </tr>
                        <tr>
                            <td>Shipping</td>
                            <td class="text-end">$<?= number_format($shipping, 2) ?></td>
                        </tr>
                        <tr>
                            <td>Tax (<?= ($taxRate * 100) ?>%)</td>
                            <td class="text-end">$<?= number_format($tax, 2) ?></td>
                        </tr>
                        <tr class="table-active">
                            <th>Total</th>
                            <th class="text-end">$<?= number_format($total, 2) ?></th>
                        </tr>
                    </table>
                    
                    <button type="submit" form="checkoutForm" class="btn btn-primary w-100 py-2">
                        <i class="fas fa-credit-card me-2"></i>Place Order
                    </button>
                    
                    <div class="mt-3 text-center">
                        <a href="<?= BASE_URL ?>/shopping_cart.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Back to Cart
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <h6 class="mb-3"><i class="fas fa-shield-alt me-2 text-primary"></i>Secure Checkout</h6>
                    <p class="small text-muted">
                        Your personal information is protected by 256-bit SSL encryption. 
                        We don't store your credit card details.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>