<?php
// Correct path for wishlist.php in templates directory
require_once __DIR__ . '/../cart/config/constant.php';
require_once __DIR__ . '/../cart/includes/auth.php';
require_once __DIR__ . '/../cart/classes/Product.php';
require_once BASE_PATH . '/classes/Wishlist.php';

$wishlist = new Wishlist();
$products = $wishlist->getUserWishlist($_SESSION['user']['id']);  // Changed from user_id to user['id']

$pageTitle = "My Wishlist";
require_once BASE_PATH . '/templates/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>My Wishlist</h1>
        <a href="<?= BASE_URL ?>/templates/products.php" class="btn btn-outline-primary">
            <i class="fas fa-plus me-1"></i> Continue Shopping
        </a>
    </div>
    
    <?php if (empty($products)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-heart fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">Your Wishlist is Empty</h4>
                <p class="text-muted">Save your favorite items here for later.</p>
                <a href="<?= BASE_URL ?>/templates/products.php" class="btn btn-primary mt-3">
                    <i class="fas fa-store me-1"></i> Browse Products
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($products as $product): ?>
            <div class="col">
                <div class="card h-100 product-card">
                    <div class="position-absolute top-0 end-0 m-3">
                        <a href="<?= BASE_URL ?>/includes/remove_from_wishlist.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-times"></i>
                        </a>
                    </div>
                    <img src="<?= BASE_URL ?>/assets/images/products/<?= htmlspecialchars($product['image'] ?? 'placeholder.jpg') ?>" 
                         class="card-img-top product-img p-3" 
                         alt="<?= htmlspecialchars($product['name']) ?>">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                        <div class="mb-2">
                            <span class="badge bg-primary"><?= htmlspecialchars($product['category']) ?></span>
                        </div>
                        <p class="card-text text-success h4 mb-3">$<?= number_format($product['price'], 2) ?></p>
                        <div class="mt-auto">
                            <a href="<?= BASE_URL ?>/templates/product_detail.php?id=<?= $product['id'] ?>" 
                               class="btn btn-outline-primary w-100 mb-2">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                            <form action="<?= BASE_URL ?>/includes/add_to_cart.php" method="POST" class="d-flex">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="redirect" value="<?= BASE_URL ?>/templates/wishlist.php">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>