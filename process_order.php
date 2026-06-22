<?php
require_once __DIR__ . '/config/constant.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Order.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Product.php';
require_once __DIR__ . '/classes/Cart.php';
require_once __DIR__ . '/classes/Address.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAuth();

// Initialize classes
$order = new Order();
$user = new User();
$product = new Product();
$cart = new Cart();
$address = new Address();

$userId = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
            throw new Exception("Invalid CSRF token");
        }

        // Validate required data
        $required = ['shipping_address', 'payment_method', 'subtotal', 'shipping', 'tax', 'total'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        // Get shipping address details
        $shippingAddressId = (int)$_POST['shipping_address'];
        $addressDetails = $address->getAddressById($shippingAddressId, $userId);
        
        if (!$addressDetails) {
            throw new Exception("Invalid shipping address");
        }

        // Format address string
        $shippingAddress = implode(', ', array_filter([
            $addressDetails['street_address1'],
            $addressDetails['street_address2'],
            $addressDetails['city'],
            $addressDetails['state'],
            $addressDetails['postal_code'],
            $addressDetails['country']
        ]));

        // Create order data
        $orderData = [
            'user_id' => $userId,
            'total_amount' => (float)$_POST['total'],
            'payment_method' => htmlspecialchars($_POST['payment_method']),
            'shipping_address' => $shippingAddress,
            'status' => 'to_pay', // Initial status
            'payment_status' => 'pending',
            'subtotal' => (float)$_POST['subtotal'],
            'shipping_cost' => (float)$_POST['shipping'],
            'tax_amount' => (float)$_POST['tax'],
            'order_notes' => !empty($_POST['order_notes']) ? htmlspecialchars($_POST['order_notes']) : null
        ];

        // Create the order
        $orderId = $order->createOrder($orderData);
        
        if (!$orderId) {
            throw new Exception("Failed to create order");
        }

        // Add order items from cart
        $selectedItems = $_SESSION['selected_items'] ?? [];
        $cartItems = array_filter($_SESSION['cart'] ?? [], function($item) use ($selectedItems) {
            return in_array($item['id'], $selectedItems);
        });

        foreach ($cartItems as $item) {
            $order->addOrderItem([
                'order_id' => $orderId,
                'product_id' => $item['id'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'total' => $item['price'] * $item['quantity']
            ]);

            // Update product stock (optional)
            $product->decreaseStock($item['id'], $item['quantity']);
        }

        // Clear selected items from cart
        unset($_SESSION['selected_items']);
        
        // Remove purchased items from cart
        foreach ($selectedItems as $itemId) {
            $cart->removeItem($userId, $itemId);
        }
        
        // Redirect to order confirmation
        $_SESSION['order_success'] = $orderId;
        header("Location: " . BASE_URL . "/order_success.php");
        exit;

    } catch (Exception $e) {
        error_log("Order processing error: " . $e->getMessage());
        $_SESSION['error'] = "Order processing failed: " . $e->getMessage();
        header("Location: " . BASE_URL . "/checkout.php");
        exit;
    }
}

// Set status and search query from GET parameters or default values
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';

// Get user orders with optional filters
$orders = $order->getUserOrders($userId, $status, $searchQuery);

// Get order status counts
$counts = $order->getOrderStatusCounts($userId);

$pageTitle = "My Orders";
require_once __DIR__ . '/templates/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">My Orders</h2>
        </div>
    </div>

    <!-- Status Tabs -->
    <div class="row mb-4">
        <div class="col-12">
            <ul class="nav nav-tabs" id="orderStatusTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?= $status === 'all' ? 'active' : '' ?>" 
                       href="?status=all">All</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?= $status === 'to_pay' ? 'active' : '' ?>" 
                       href="?status=to_pay">To Pay</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?= $status === 'to_ship' ? 'active' : '' ?>" 
                       href="?status=to_ship">To Ship</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?= $status === 'to_receive' ? 'active' : '' ?>" 
                       href="?status=to_receive">To Receive</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?= $status === 'completed' ? 'active' : '' ?>" 
                       href="?status=completed">Completed</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?= $status === 'cancelled' ? 'active' : '' ?>" 
                       href="?status=cancelled">Cancelled</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?= $status === 'return_refund' ? 'active' : '' ?>" 
                       href="?status=return_refund">Return/Refund</a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="row mb-4">
        <div class="col-12">
            <form method="get" action="">
                <input type="hidden" name="status" value="<?= $status ?>">
                <div class="input-group">
                    <input type="text" class="form-control" name="search" 
                           placeholder="Search by Seller Name, Order ID or Product name" 
                           value="<?= htmlspecialchars($searchQuery) ?>">
                    <button class="btn btn-primary" type="submit">Search</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Orders List -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($orders)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-box-open fa-4x text-muted mb-4"></i>
                        <h4 class="text-muted">No orders found</h4>
                        <p class="text-muted">You don't have any orders in this category yet.</p>
                        <a href="<?= BASE_URL ?>/templates/products.php" class="btn btn-primary">
                            <i class="fas fa-shopping-bag me-1"></i> Start Shopping
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-<?= getStatusBadgeColor($order['status']) ?> me-2">
                                        <?= ucfirst(str_replace('_', ' ', $order['status'])) ?>
                                    </span>
                                    <span class="text-muted">Order #<?= $order['order_number'] ?></span>
                                </div>
                                <small class="text-muted">
                                    <?= date('M d, Y', strtotime($order['created_at'])) ?>
                                </small>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <!-- Seller Info -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <span class="fw-bold"><?= htmlspecialchars($order['seller_name']) ?></span>
                                    <?php if ($order['is_preferred_seller']): ?>
                                        <span class="badge bg-warning text-dark ms-2">Preferred</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <a href="#" class="btn btn-sm btn-outline-secondary me-2">
                                        <i class="fas fa-comment-dots"></i> Chat
                                    </a>
                                    <a href="#" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-store"></i> View Shop
                                    </a>
                                </div>
                            </div>
                            
                            <!-- Order Items -->
                            <?php 
                            $orderItems = $order->getOrderItems($order['id']);
                            foreach ($orderItems as $item): 
                            ?>
                                <div class="row align-items-center mb-3 py-2 border-bottom">
                                    <div class="col-md-2">
                                        <img src="<?= BASE_URL ?>/assets/images/products/<?= htmlspecialchars($item['image']) ?>" 
                                             class="img-fluid rounded" 
                                             alt="<?= htmlspecialchars($item['name']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="mb-1"><?= htmlspecialchars($item['name']) ?></h6>
                                        <small class="text-muted">
                                            <?php if (!empty($item['variation'])): ?>
                                                Variation: <?= htmlspecialchars($item['variation']) ?><br>
                                            <?php endif; ?>
                                            Qty: <?= $item['quantity'] ?>
                                        </small>
                                        <div class="mt-2">
                                            <small class="text-muted">Order ID: <?= $order['order_number'] ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <span class="fw-bold">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <?php if ($order['status'] === 'completed' && !$item['is_rated']): ?>
                                            <button class="btn btn-sm btn-success rate-product-btn" 
                                                    data-order-id="<?= $order['id'] ?>"
                                                    data-product-id="<?= $item['product_id'] ?>">
                                                Rate Product
                                            </button>
                                        <?php elseif ($item['is_rated']): ?>
                                            <span class="badge bg-success">Rated</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <!-- Order Total and Actions -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="text-end">
                                    <small class="text-muted">Order Total:</small>
                                    <h5 class="mb-0">$<?= number_format($order['total_amount'], 2) ?></h5>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if ($order['status'] === 'completed'): ?>
                                        <a href="#" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-shopping-cart me-1"></i> Buy Again
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($order['status'] === 'to_pay'): ?>
                                        <button class="btn btn-primary btn-sm pay-now-btn" 
                                                data-order-id="<?= $order['id'] ?>">
                                            <i class="fas fa-credit-card me-1"></i> Pay Now
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm cancel-order-btn" 
                                                data-order-id="<?= $order['id'] ?>">
                                            <i class="fas fa-times me-1"></i> Cancel Order
                                        </button>
                                    <?php elseif ($order['status'] === 'to_receive'): ?>
                                        <button class="btn btn-success btn-sm confirm-receipt-btn" 
                                                data-order-id="<?= $order['id'] ?>">
                                            <i class="fas fa-check me-1"></i> Confirm Receipt
                                        </button>
                                        <button class="btn btn-outline-secondary btn-sm">
                                            <i class="fas fa-truck me-1"></i> Track Order
                                        </button>
                                    <?php elseif ($order['status'] === 'completed' && !$order['is_seller_rated']): ?>
                                        <button class="btn btn-outline-primary btn-sm rate-seller-btn" 
                                                data-order-id="<?= $order['id'] ?>"
                                                data-seller-id="<?= $order['seller_id'] ?>">
                                            <i class="fas fa-star me-1"></i> Rate Seller
                                        </button>
                                    <?php endif; ?>
                                    
                                    <a href="<?= BASE_URL ?>/templates/order_detail.php?id=<?= $order['id'] ?>" 
                                       class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-eye me-1"></i> View Details
                                    </a>
                                </div>
                            </div>
                            
                            <?php if ($order['status'] === 'completed' && $order['is_seller_rated']): ?>
                                <div class="mt-3">
                                    <small class="text-muted">Waiting for seller to give you a rating</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled">
                            <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                        </li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item">
                            <a class="page-link" href="#">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Rating Modal -->
<div class="modal fade" id="ratingModal" tabindex="-1" aria-labelledby="ratingModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ratingModalLabel">Rate Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="ratingForm" method="post" action="<?= BASE_URL ?>/includes/submit_rating.php">
                <input type="hidden" name="order_id" id="ratingOrderId">
                <input type="hidden" name="product_id" id="ratingProductId">
                <input type="hidden" name="seller_id" id="ratingSellerId">
                <input type="hidden" name="type" id="ratingType">
                <input type="hidden" name="rating_value" id="ratingValue">
                
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="rating-stars mb-3" style="font-size: 2rem;">
                            <i class="far fa-star" data-rating="1"></i>
                            <i class="far fa-star" data-rating="2"></i>
                            <i class="far fa-star" data-rating="3"></i>
                            <i class="far fa-star" data-rating="4"></i>
                            <i class="far fa-star" data-rating="5"></i>
                        </div>
                        <small class="text-muted" id="ratingPrompt">Tap to rate</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reviewText" class="form-label">Review (Optional)</label>
                        <textarea class="form-control" id="reviewText" name="review_text" rows="3" 
                                  placeholder="Share your experience..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Submit Rating</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize rating stars
    const stars = document.querySelectorAll('.rating-stars i');
    stars.forEach(star => {
        star.addEventListener('click', function() {
            const rating = parseInt(this.getAttribute('data-rating'));
            document.getElementById('ratingValue').value = rating;
            
            // Update star display
            stars.forEach((s, index) => {
                if (index < rating) {
                    s.classList.remove('far');
                    s.classList.add('fas');
                } else {
                    s.classList.remove('fas');
                    s.classList.add('far');
                }
            });
            
            // Update prompt text
            const prompts = [
                'Poor',
                'Fair',
                'Good',
                'Very Good',
                'Excellent'
            ];
            document.getElementById('ratingPrompt').textContent = prompts[rating - 1];
        });
    });
    
    // Handle rate product button clicks
    document.querySelectorAll('.rate-product-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            const productId = this.getAttribute('data-product-id');
            
            document.getElementById('ratingOrderId').value = orderId;
            document.getElementById('ratingProductId').value = productId;
            document.getElementById('ratingType').value = 'product';
            
            // Reset stars
            stars.forEach(star => {
                star.classList.remove('fas');
                star.classList.add('far');
            });
            document.getElementById('ratingPrompt').textContent = 'Tap to rate';
            document.getElementById('reviewText').value = '';
            
            const modal = new bootstrap.Modal(document.getElementById('ratingModal'));
            modal.show();
        });
    });
    
    // Handle rate seller button clicks
    document.querySelectorAll('.rate-seller-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            const sellerId = this.getAttribute('data-seller-id');
            
            document.getElementById('ratingOrderId').value = orderId;
            document.getElementById('ratingSellerId').value = sellerId;
            document.getElementById('ratingType').value = 'seller';
            
            // Reset stars
            stars.forEach(star => {
                star.classList.remove('fas');
                star.classList.add('far');
            });
            document.getElementById('ratingPrompt').textContent = 'Tap to rate';
            document.getElementById('reviewText').value = '';
            
            const modal = new bootstrap.Modal(document.getElementById('ratingModal'));
            modal.show();
        });
    });
    
    // Handle pay now button clicks
    document.querySelectorAll('.pay-now-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            if (confirm('Are you sure you want to proceed with payment?')) {
                window.location.href = `<?= BASE_URL ?>/payment.php?order_id=${orderId}`;
            }
        });
    });
    
    // Handle cancel order button clicks
    document.querySelectorAll('.cancel-order-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            if (confirm('Are you sure you want to cancel this order?')) {
                fetch('<?= BASE_URL ?>/includes/cancel_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `order_id=${orderId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while cancelling the order.');
                });
            }
        });
    });
    
    // Handle confirm receipt button clicks
    document.querySelectorAll('.confirm-receipt-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            if (confirm('Have you received this order in good condition?')) {
                fetch('<?= BASE_URL ?>/includes/confirm_receipt.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `order_id=${orderId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while confirming receipt.');
                });
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/templates/footer.php';

// Helper function to get badge color based on status
function getStatusBadgeColor($status) {
    switch ($status) {
        case 'to_pay': return 'warning';
        case 'to_ship': return 'info';
        case 'to_receive': return 'primary';
        case 'completed': return 'success';
        case 'cancelled': return 'danger';
        case 'return_refund': return 'secondary';
        default: return 'light text-dark';
    }
}
?>