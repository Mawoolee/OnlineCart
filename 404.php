<?php
http_response_code(404);
$pageTitle = "Page Not Found";
require_once __DIR__ . '/header.php';
?>

<div class="container my-5 py-5 text-center">
    <div class="display-1 text-muted mb-4">404</div>
    <h1 class="mb-4">Oops! Page not found.</h1>
    <p class="lead mb-4">The page you're looking for doesn't exist or has been moved.</p>
    <a href="<?= BASE_URL ?>" class="btn btn-primary btn-lg">
        <i class="fas fa-home me-2"></i> Go to Homepage
    </a>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>