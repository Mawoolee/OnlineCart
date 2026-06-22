<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/classes/Product.php';
require_once __DIR__ . '/classes/Cart.php';  // Add this line

$product = new Product();
$cart = new Cart();  // Add this line if your header needs a Cart instance

$featuredProducts = $product->getAllProducts(1, 8);
$newArrivals = $product->getAllProducts(1, 4);

$pageTitle = "Home - ShopCart";
require_once __DIR__ . '/templates/header.php';
?>

<!-- Opening Section -->
<section class="hero-section bg-light py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Shop the Latest Trends</h1>
                <p class="lead mb-4">Discover amazing products at unbeatable prices with fast delivery and excellent customer service.</p>
                <div class="d-flex gap-3">
                    <a href="/cart/templates/products.php" class="btn btn-primary btn-lg px-4">Shop Now</a>
                    <a href="#featured" class="btn btn-outline-secondary btn-lg px-4">Explore</a>
                </div>
            </div>
            <div class="col-lg-6">
                <img src="<?= BASE_URL ?>/assets/images/ShopCart.jpg" alt="Shopping" class="img-fluid rounded shadow">
            </div>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section id="featured" class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h2 class="fw-bold">Featured Products</h2>
            <a href="/cart/templates/products.php" class="btn btn-outline-primary">View All</a>
        </div>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
            <?php foreach ($featuredProducts as $product): ?>
            <div class="col">
                <div class="card h-100 product-card">
                    <img src="<?= BASE_URL ?>/assets/images/products/<?= escape($product['image'] ?? 'placeholder.jpg') ?>" 
                         class="card-img-top product-img p-3" 
                         alt="<?= escape($product['name']) ?>">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= escape($product['name']) ?></h5>
                        <div class="mb-2">
                            <span class="badge bg-primary"><?= escape($product['category']) ?></span>
                        </div>
                        <p class="card-text text-success h4 mb-3">$<?= number_format($product['price'], 2) ?></p>
                        <div class="mt-auto">
                            <a href="/cart/templates/product_detail.php?id=<?= $product['id'] ?>" 
                               class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- New Arrivals -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h2 class="fw-bold">New Arrivals</h2>
            <a href="/cart/templates/products.php" class="btn btn-outline-primary">View All</a>
        </div>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
            <?php foreach ($newArrivals as $product): ?>
            <div class="col">
                <div class="card h-100 product-card">
                    <div class="position-absolute top-0 start-0 m-3">
                        <span class="badge bg-danger">New</span>
                    </div>
                    <img src="<?= BASE_URL ?>/assets/images/products/<?= escape($product['image'] ?? 'placeholder.jpg') ?>" 
                         class="card-img-top product-img p-3" 
                         alt="<?= escape($product['name']) ?>">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= escape($product['name']) ?></h5>
                        <p class="card-text text-success h4 mb-3">$<?= number_format($product['price'], 2) ?></p>
                        <div class="mt-auto">
                            <a href="/cart/templates/product_detail.php?id=<?= $product['id'] ?>" 
                               class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="text-center p-4 border rounded h-100">
                    <div class="mb-3 text-primary">
                        <i class="fas fa-truck fa-3x"></i>
                    </div>
                    <h4>Free Shipping</h4>
                    <p class="text-muted">On all orders over $50</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-4 border rounded h-100">
                    <div class="mb-3 text-primary">
                        <i class="fas fa-undo fa-3x"></i>
                    </div>
                    <h4>Easy Returns</h4>
                    <p class="text-muted">30-day return policy</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-4 border rounded h-100">
                    <div class="mb-3 text-primary">
                        <i class="fas fa-lock fa-3x"></i>
                    </div>
                    <h4>Secure Payment</h4>
                    <p class="text-muted">100% secure checkout</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">What Our Customers Say</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="card-text">"Great products and excellent customer service. Will definitely shop here again!"</p>
                        <div class="d-flex align-items-center mt-3">
                            <img src="<?= BASE_URL ?>/assets/images/avatar1.jpg" class="rounded-circle me-3" width="50" alt="Customer">
                            <div>
                                <h6 class="mb-0">Sarah Johnson</h6>
                                <small class="text-muted">Verified Buyer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="card-text">"Fast shipping and the product quality exceeded my expectations. Highly recommended!"</p>
                        <div class="d-flex align-items-center mt-3">
                            <img src="<?= BASE_URL ?>/assets/images/avatar2.jpg" class="rounded-circle me-3" width="50" alt="Customer">
                            <div>
                                <h6 class="mb-0">Michael Chen</h6>
                                <small class="text-muted">Verified Buyer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <p class="card-text">"Good prices and selection. Had a small issue but customer service resolved it quickly."</p>
                        <div class="d-flex align-items-center mt-3">
                            <img src="<?= BASE_URL ?>/assets/images/avatar3.jpg" class="rounded-circle me-3" width="50" alt="Customer">
                            <div>
                                <h6 class="mb-0">David Wilson</h6>
                                <small class="text-muted">Verified Buyer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/templates/footer.php'; ?>