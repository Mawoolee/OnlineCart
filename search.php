<?php
require_once __DIR__ . '/../classes/Product.php';
require_once __DIR__ . '/../classes/Search.php';

$searchTerm = $_GET['q'] ?? '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 12;

$search = new Search();
$results = $search->searchProducts($searchTerm, $page, $perPage);
$totalResults = $search->countSearchResults($searchTerm);
$totalPages = ceil($totalResults / $perPage);

$pageTitle = "Search Results for \"$searchTerm\"";
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>Search Results for "<?= htmlspecialchars($searchTerm) ?>"</h2>
            <p class="text-muted"><?= $totalResults ?> results found</p>
            
            <form method="get" action="search.php" class="mb-4">
                <div class="input-group">
                    <input type="text" name="q" class="form-control" 
                           value="<?= htmlspecialchars($searchTerm) ?>" 
                           placeholder="Search products...">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php if (empty($results)): ?>
        <div class="alert alert-info">
            No products found matching your search. Try different keywords.
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
            <?php foreach ($results as $product): ?>
            <div class="col">
                <div class="card h-100 product-card">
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
                            <a href="product_detail.php?id=<?= $product['id'] ?>" 
                               class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <form action="add_to_cart.php" method="POST" class="d-flex">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="redirect" value="search.php?q=<?= urlencode($searchTerm) ?>">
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
                    <a class="page-link" href="?q=<?= urlencode($searchTerm) ?>&page=<?= $page-1 ?>">Previous</a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?q=<?= urlencode($searchTerm) ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?q=<?= urlencode($searchTerm) ?>&page=<?= $page+1 ?>">Next</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>