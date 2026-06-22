<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Product.php';

$product = new Product();
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$category = $_GET['category'] ?? null;
$search = $_GET['search'] ?? null;

try {
    $categories = $product->getCategories();
    
    if ($search) {
        $products = $product->searchProducts($search, $page, PRODUCTS_PER_PAGE);
        $totalProducts = $product->getTotalProducts($search);
    } else {
        $products = $product->getAllProducts($page, PRODUCTS_PER_PAGE, $category);
        $totalProducts = $product->getTotalProducts($category);
    }
    
    $totalPages = ceil($totalProducts / PRODUCTS_PER_PAGE);
} catch (Exception $e) {
    $error = "Error loading products: " . $e->getMessage();
    $products = [];
    $totalPages = 1;
}

$pageTitle = "Products";
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h1>Our Products</h1>
            <p class="text-muted">Showing <?= count($products) ?> of <?= $totalProducts ?> products</p>
        </div>
        <div class="col-md-6">
            <form method="get" class="d-flex">
                <input type="hidden" name="category" value="<?= escape($category ?? '') ?>">
                <input type="text" name="search" class="form-control me-2" 
                       placeholder="Search products..." value="<?= escape($search ?? '') ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
    </div>
    
    <div class="row mb-4">
        <div class="col-12">
            <div class="btn-group flex-wrap" role="group">
                <a href="?search=<?= urlencode($search ?? '') ?>" 
                   class="btn btn-outline-secondary <?= empty($category) ? 'active' : '' ?>">
                    All Categories
                </a>
                <?php foreach ($categories as $cat): ?>
                <a href="?category=<?= urlencode($cat['category']) ?>&search=<?= urlencode($search ?? '') ?>" 
                   class="btn btn-outline-secondary <?= $category === $cat['category'] ? 'active' : '' ?>">
                    <?= escape($cat['category']) ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= escape($error) ?></div>
    <?php elseif (empty($products)): ?>
        <div class="alert alert-info">No products found. Try a different search.</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($products as $product): ?>
            <div class="col">
                <div class="card h-100 product-card">
                    <img src="<?= BASE_URL ?>/assets/images/products/<?= escape($product['image'] ?? 'placeholder.jpg') ?>" 
                         class="card-img-top product-img p-3" 
                         alt="<?= escape($product['name']) ?>">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= escape($product['name']) ?></h5>
                        <div class="mb-2">
                            <span class="badge bg-primary"><?= escape($product['category']) ?></span>
                            <?php if ($product['stock_quantity'] > 0): ?>
                                <span class="badge bg-success">In Stock</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Out of Stock</span>
                            <?php endif; ?>
                        </div>
                        <p class="card-text text-success h4 mb-3">$<?= number_format($product['price'], 2) ?></p>
                        <div class="mt-auto">
                            <a href="product_detail.php?id=<?= $product['id'] ?>" 
                               class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                            <?php if ($product['stock_quantity'] > 0 && isset($_SESSION['user_id'])): ?>
                            <form action="<?= BASE_URL ?>/includes/add_to_cart.php" method="post" class="d-flex">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="redirect" value="<?= BASE_URL . '/products.php' ?>">
                                <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>" 
                                    class="form-control me-2" style="width: 70px;">
                                <button type="submit" class="btn btn-outline-primary flex-grow-1">
                                    <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" 
                       href="?page=<?= $page-1 ?><?= $category ? '&category='.urlencode($category) : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>" 
                       aria-label="Previous">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" 
                       href="?page=<?= $i ?><?= $category ? '&category='.urlencode($category) : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>">
                        <?= $i ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" 
                       href="?page=<?= $page+1 ?><?= $category ? '&category='.urlencode($category) : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>" 
                       aria-label="Next">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>