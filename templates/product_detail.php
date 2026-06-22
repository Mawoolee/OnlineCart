<?php
require_once dirname(__DIR__) . '/config/constant.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/classes/Product.php';
require_once BASE_PATH . '/classes/Cart.php';
require_once BASE_PATH . '/classes/Wishlist.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: products.php");
    exit;
}

$product = new Product();
$productDetails = $product->getProductById((int)$_GET['id']);

if (!$productDetails) {
    header("Location: products.php");
    exit;
}

$cart = new Cart();
$userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;
$inCart = $userId ? $cart->getCartItem($userId, (int)$_GET['id']) : null;

$pageTitle = $productDetails['name'];

require_once BASE_PATH . '/templates/header.php';

?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <img src="<?= BASE_URL ?>/assets/images/products/<?= escape($productDetails['image'] ?? 'placeholder.jpg') ?>" 
                     class="card-img-top p-4" 
                     alt="<?= escape($productDetails['name']) ?>">
            </div>
            
            <!-- Share Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Share</h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary"><i class="fab fa-facebook-f"></i></button>
                        <button class="btn btn-outline-secondary"><i class="fab fa-twitter"></i></button>
                        <button class="btn btn-outline-secondary"><i class="fab fa-pinterest"></i></button>
                        <button class="btn btn-outline-secondary"><i class="fas fa-envelope"></i></button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <h1 class="mb-3"><?= escape($productDetails['name']) ?></h1>
            
            <div class="d-flex align-items-center mb-3">
                <span class="text-warning me-2">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star<?= $i <= 4 ? '' : '-half-alt' ?>"></i>
                    <?php endfor; ?>
                </span>
                <span class="text-muted me-3">(24 reviews)</span>
                
                <?php if (isset($_SESSION['user']['id'])): ?>
                    <?php 
                    $wishlist = new Wishlist();
                    $inWishlist = $wishlist->isInWishlist($_SESSION['user']['id'], $productDetails['id']);
                    $wishlistCount = $wishlist->getWishlistCount($productDetails['id']);
                    ?>
                    <form method="post" action="<?= BASE_URL ?>/includes/toggle_wishlist.php" class="d-inline-block">
                        <input type="hidden" name="product_id" value="<?= $productDetails['id'] ?>">
                        <input type="hidden" name="redirect" value="<?= BASE_URL ?>/templates/product_detail.php?id=<?= $productDetails['id'] ?>">
                        <button type="submit" class="btn btn-link p-0 border-0 bg-transparent" title="<?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                            <i class="fas fa-heart <?= $inWishlist ? 'text-danger' : 'text-muted' ?>" style="font-size: 1.1rem;"></i>
                        </button>
                    </form>
                    <span class="text-muted ms-1">(<?= $wishlistCount ?>)</span>
                <?php endif; ?>
            </div>
            
            <div class="mb-4">
                <span class="h3 text-primary">$<?= number_format($productDetails['price'], 2) ?></span>
                <?php if ($productDetails['stock_quantity'] > 0): ?>
                    <span class="badge bg-success ms-2">In Stock</span>
                <?php else: ?>
                    <span class="badge bg-danger ms-2">Out of Stock</span>
                <?php endif; ?>
            </div>
            
            <div class="mb-4">
                <h5>Description</h5>
                <p class="text-muted"><?= nl2br(escape($productDetails['description'])) ?></p>
            </div>
            
            <div class="mb-4">
                <h5>Quantity</h5>
                <div class="input-group" style="width: 150px;">
                    <button type="button" class="btn btn-outline-secondary quantity-minus">-</button>
                    <input type="number" id="product-quantity" class="form-control text-center" value="1" min="1" max="<?= $productDetails['stock_quantity'] ?>">
                    <button type="button" class="btn btn-outline-secondary quantity-plus">+</button>
                </div>
            </div>
            
            <?php if (isset($_SESSION['user']['id'])): ?>
                <div class="d-flex gap-3 mb-4">
                    <!-- Add to Cart Button -->
                    <form method="post" action="<?= BASE_URL ?>/includes/add_to_cart.php" class="w-100">
                        <input type="hidden" name="product_id" value="<?= $productDetails['id'] ?>">
                        <input type="hidden" name="quantity" value="1" id="product-quantity">
                        <input type="hidden" name="redirect" value="<?= BASE_URL ?>/shopping_cart.php">
                        <button type="submit" class="btn btn-primary py-3 w-100" style="font-size: 1.1rem;">
                            <i class="fas fa-shopping-cart me-2"></i>
                            <?= $inCart ? 'ADD TO CART' : 'ADD TO CART' ?>
                        </button>
                    </form>
                    
                    <!-- Buy Now Button -->
                    <form method="post" action="<?= BASE_URL ?>/includes/add_to_cart.php" class="w-100">
                        <input type="hidden" name="product_id" value="<?= $productDetails['id'] ?>">
                        <input type="hidden" name="quantity" value="1" id="product-quantity">
                        <input type="hidden" name="redirect" value="<?= BASE_URL ?>/templates/checkout.php">
                        <button type="submit" class="btn btn-success py-3 w-100" style="font-size: 1.1rem;">
                            <i class="fas fa-bolt me-2"></i>
                            BUY NOW
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-4">
                    Please <a href="<?= BASE_URL ?>/login.php" class="alert-link">LOGIN</a> to add items to your cart.
                </div>
            <?php endif; ?>

            <!-- Product Details Section -->
            <div class="mb-4">
                <h5>Product Details</h5>
                <ul class="list-unstyled">
                    <li><strong>Category:</strong> <?= escape($productDetails['category']) ?></li>
                    <li><strong>SKU:</strong> PROD-<?= str_pad($productDetails['id'], 4, '0', STR_PAD_LEFT) ?></li>
                    <li><strong>Availability:</strong> <?= $productDetails['stock_quantity'] ?> items in stock</li>
                </ul>
            </div>
            
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/templates/products.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Products
                </a>
                <?php if (isset($_SESSION['user']['id'])): ?>
                <a href="<?= BASE_URL ?>/shopping_cart.php" class="btn btn-outline-primary">
                    <i class="fas fa-shopping-cart me-1"></i> View Cart
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Product reviews section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Customer Reviews</h5>
                        
                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            <div class="display-4 text-warning mb-2">4.5</div>
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?= $i <= 4 ? '' : '-half-alt' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="text-muted">Based on 24 reviews</p>
                        </div>
                        
                        <div class="col-md-8">
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <form class="mb-3">
                                    <h6>Write a Review</h6>
                                    <div class="mb-3">
                                        <div class="rating">
                                            <input type="radio" id="star5" name="rating" value="5"><label for="star5"></label>
                                            <input type="radio" id="star4" name="rating" value="4"><label for="star4"></label>
                                            <input type="radio" id="star3" name="rating" value="3"><label for="star3"></label>
                                            <input type="radio" id="star2" name="rating" value="2"><label for="star2"></label>
                                            <input type="radio" id="star1" name="rating" value="1"><label for="star1"></label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <textarea class="form-control" placeholder="Your review" rows="3"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Submit Review</button>
                                </form>
                            <?php else: ?>
                                <p class="text-muted">Please <a href="<?= BASE_URL ?>/login.php">login</a> to write a review.</p>
                            <?php endif; ?>
                            
                            <hr>
                            
                            <div class="review">
                                <div class="d-flex justify-content-between mb-2">
                                    <strong>John D.</strong>
                                    <small class="text-muted">2 days ago</small>
                                </div>
                                <div class="mb-2 text-warning">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                                <p>Great product! Works exactly as described. Very happy with my purchase.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const quantityInput = document.getElementById('product-quantity');
    const quantityMinus = document.querySelector('.quantity-minus');
    const quantityPlus = document.querySelector('.quantity-plus');
    
    quantityMinus.addEventListener('click', function() {
        let value = parseInt(quantityInput.value);
        if (value > 1) {
            quantityInput.value = value - 1;
        }
    });
    
    quantityPlus.addEventListener('click', function() {
        let value = parseInt(quantityInput.value);
        if (value < <?= $productDetails['stock_quantity'] ?>) {
            quantityInput.value = value + 1;
        }
    });
    
    // Update hidden quantity field when value changes
    quantityInput.addEventListener('change', function() {
        document.getElementById('product-quantity').value = this.value;
    });
});
</script>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>