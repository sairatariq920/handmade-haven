<?php

$pageTitle = 'Home';

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

$heroProducts = get_products(['sort' => 'latest']);
$heroProducts = array_slice($heroProducts, 0, 3);
?>

<section class="hero home-hero py-5 position-relative">
    <div class="hero-overlay"></div>
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge-soft">Modern handmade luxury</span>
                <h1 class="display-4 fw-bold mb-3">Elevate your space with refined artisan style</h1>
                <p class="lead text-muted">Discover curated décor, accessories, and gift pieces designed for a modern home with warmth, texture, and timeless detail.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="<?= BASE_URL ?>pages/shop.php" class="btn btn-dark btn-lg">Shop the Collection</a>
                    <a href="<?= BASE_URL ?>pages/about.php" class="btn btn-outline-dark btn-lg">Our Story</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-cards">
                    <div class="hero-card hero-card-top p-4 mb-4">
                        <span class="badge-soft">Featured</span>
                        <h3 class="mt-3">Signature pieces</h3>
                        <p class="text-muted">Curated goods that blend luxury with thoughtful craftsmanship.</p>
                        <a href="<?= BASE_URL ?>pages/shop.php" class="btn btn-outline-dark btn-sm mt-3">Explore</a>
                    </div>
                    <div class="hero-card hero-card-bottom p-4">
                        <span class="badge-soft">Fast support</span>
                        <h3 class="mt-3">Personal styling help</h3>
                        <p class="text-muted">Need a gift or room refresh? We’ll help you choose the perfect piece.</p>
                        <a href="<?= BASE_URL ?>pages/contact.php" class="btn btn-outline-dark btn-sm mt-3">Contact Us</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="row mb-4">
        <div class="col-md-12 text-center">
            <h2 class="section-title">Featured products</h2>
            <p class="text-muted mx-auto" style="max-width: 720px;">Handpicked favorites from our latest arrivals — styled to feel elegant, modern, and effortless.</p>
        </div>
    </div>
    <div class="row g-4">
        <?php if ($heroProducts): ?>
            <?php foreach ($heroProducts as $product): ?>
                <?php $images = get_product_images((int) $product['id']); ?>
                <?php $mainImage = $images[0]['image_path'] ?? null; ?>
                <div class="col-md-4">
                    <div class="card product-card h-100 shadow-sm border-0 overflow-hidden">
                        <?php if ($mainImage): ?>
                            <div class="product-card-media">
                                <img src="<?= BASE_URL ?>assets/uploads/<?= sanitize_input($mainImage) ?>" alt="<?= sanitize_input($product['name']) ?>" class="img-fluid">
                            </div>
                        <?php endif; ?>
                        <div class="card-body p-4">
                            <span class="badge-soft">New Arrival</span>
                            <h5 class="card-title mt-3"><?= sanitize_input($product['name']) ?></h5>
                            <p class="text-muted mb-3"><?= sanitize_input(substr($product['description'] ?? '', 0, 90)) ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">$<?= number_format((float) $product['price'], 2) ?></span>
                                <a href="<?= BASE_URL ?>pages/product.php?slug=<?= urlencode($product['slug']) ?>" class="btn btn-outline-dark btn-sm">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<section class="container py-5 feature-grid">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="feature-card p-4">
                <h5>Artisan quality</h5>
                <p class="text-muted">Crafted with premium materials and refined finishes for every room.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card p-4">
                <h5>Curated gifting</h5>
                <p class="text-muted">Beautifully packaged pieces that feel personal and luxurious.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card p-4">
                <h5>Timeless design</h5>
                <p class="text-muted">Soft palettes, elegant lines, and modern silhouettes you’ll love forever.</p>
            </div>
        </div>
    </div>
</section>

<section class="container py-5 modern-grid">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="collection-card p-4">
                <span class="badge-soft">Collection</span>
                <h4 class="mt-3">Home Décor</h4>
                <p class="text-muted">Warm accents for calm spaces and inviting interiors.</p>
                <a href="<?= BASE_URL ?>pages/shop.php" class="btn btn-outline-dark btn-sm mt-3">Shop Décor</a>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="collection-card p-4">
                <span class="badge-soft">Best seller</span>
                <h4 class="mt-3">Gifts & Jewelry</h4>
                <p class="text-muted">Perfectly made pieces for unforgettable moments.</p>
                <a href="<?= BASE_URL ?>pages/shop.php" class="btn btn-outline-dark btn-sm mt-3">Shop Gifts</a>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="collection-card p-4">
                <span class="badge-soft">New</span>
                <h4 class="mt-3">Seasonal picks</h4>
                <p class="text-muted">Limited-edition finds for a refreshing style update.</p>
                <a href="<?= BASE_URL ?>pages/shop.php" class="btn btn-outline-dark btn-sm mt-3">See New Arrivals</a>
            </div>
        </div>
    </div>
</section>

<section class="container py-5 check-order-panel">
    <div class="row align-items-center g-4">
        <div class="col-md-8">
            <h2 class="section-title">Track your order instantly</h2>
            <p class="text-muted">Use order number and email to check shipping and delivery updates in seconds.</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="<?= BASE_URL ?>pages/check-order.php" class="btn btn-dark btn-lg w-100">Check Order Status</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
