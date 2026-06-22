<?php
$pageTitle = "About Us";
require_once __DIR__ . '/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h1 class="display-4 fw-bold mb-4">Our Story</h1>
                <p class="lead">Founded in 2023, ShopCart began with a simple idea: to create an online shopping experience that's easy, enjoyable, and accessible to everyone.</p>
                <p>What started as a small team of passionate individuals has grown into a trusted e-commerce platform serving thousands of customers nationwide.</p>
                <div class="d-flex gap-3 mt-4">
                    <div class="text-center">
                        <h3 class="text-primary">10,000+</h3>
                        <p class="text-muted">Happy Customers</p>
                    </div>
                    <div class="text-center">
                        <h3 class="text-primary">500+</h3>
                        <p class="text-muted">Quality Products</p>
                    </div>
                    <div class="text-center">
                        <h3 class="text-primary">24/7</h3>
                        <p class="text-muted">Customer Support</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <img src="<?= BASE_URL ?>/assets/images/about-us.jpg" alt="Our Team" class="img-fluid rounded shadow">
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Our Values</h2>
            <p class="lead text-muted">What makes us different</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-primary">
                            <i class="fas fa-medal fa-3x"></i>
                        </div>
                        <h4>Quality</h4>
                        <p class="text-muted">We carefully select all products to ensure they meet our high standards.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-primary">
                            <i class="fas fa-hand-holding-heart fa-3x"></i>
                        </div>
                        <h4>Customer First</h4>
                        <p class="text-muted">Your satisfaction is our top priority. We're here to help with any questions.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-primary">
                            <i class="fas fa-leaf fa-3x"></i>
                        </div>
                        <h4>Sustainability</h4>
                        <p class="text-muted">We're committed to eco-friendly practices and responsible sourcing.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Meet The Team</h2>
            <p class="lead text-muted">The people behind ShopCart</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-3">
                <div class="card border-0 text-center">
                    <img src="<?= BASE_URL ?>/assets/images/team1.jpg" class="card-img-top rounded-circle mx-auto mt-3" style="width: 150px; height: 150px; object-fit: cover;" alt="Team Member">
                    <div class="card-body">
                        <h5 class="card-title">Alex Johnson</h5>
                        <p class="text-muted">Founder & CEO</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 text-center">
                    <img src="<?= BASE_URL ?>/assets/images/team2.jpg" class="card-img-top rounded-circle mx-auto mt-3" style="width: 150px; height: 150px; object-fit: cover;" alt="Team Member">
                    <div class="card-body">
                        <h5 class="card-title">Sarah Williams</h5>
                        <p class="text-muted">Marketing Director</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 text-center">
                    <img src="<?= BASE_URL ?>/assets/images/team3.jpg" class="card-img-top rounded-circle mx-auto mt-3" style="width: 150px; height: 150px; object-fit: cover;" alt="Team Member">
                    <div class="card-body">
                        <h5 class="card-title">Michael Chen</h5>
                        <p class="text-muted">Head of Technology</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 text-center">
                    <img src="<?= BASE_URL ?>/assets/images/team4.jpg" class="card-img-top rounded-circle mx-auto mt-3" style="width: 150px; height: 150px; object-fit: cover;" alt="Team Member">
                    <div class="card-body">
                        <h5 class="card-title">Emily Rodriguez</h5>
                        <p class="text-muted">Customer Support</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>