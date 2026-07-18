<?php

$pageTitle = 'Shop';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

$search = trim($_GET['search'] ?? '');
$categoryId = (int) ($_GET['category_id'] ?? 0);
$sort = $_GET['sort'] ?? 'latest';
$categories = get_categories();
$products = get_products(['search' => $search, 'category_id' => $categoryId, 'sort' => $sort]);
$csrf = generate_csrf_token();
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-12">
            <h2 class="section-title">Shop</h2>
            <p class="text-muted">Browse handcrafted items by category, search, and price.</p>
        </div>
    </div>

    <form method="get" class="row g-3 mb-4">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Search products" value="<?= sanitize_input($search) ?>">
        </div>
        <div class="col-md-3">
            <select name="category_id" class="form-select">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= sanitize_input($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="sort" class="form-select">
                <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-dark w-100">Apply</button>
        </div>
    </form>

    <div class="row g-4">
        <?php if ($products): ?>
            <?php foreach ($products as $product): ?>
                <?php $images = get_product_images((int) $product['id']); ?>
                <?php $mainImage = $images[0]['image_path'] ?? null; ?>
                <div class="col-md-4">
                    <div class="card product-card h-100 shadow-sm border-0 overflow-hidden">
                        <?php if ($mainImage): ?>
                            <div class="product-card-media">
                                <img src="<?= BASE_URL ?>assets/uploads/<?= sanitize_input($mainImage) ?>" alt="<?= sanitize_input($product['name']) ?>" class="img-fluid w-100">
                            </div>
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title mb-1"><?= sanitize_input($product['name']) ?></h5>
                            <p class="text-muted small mb-2"><?= sanitize_input($product['category_name'] ?? 'Uncategorized') ?></p>
                            <p class="card-text text-muted mb-3"><?= sanitize_input(substr($product['description'] ?? '', 0, 120)) ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold price-tag">$<?= number_format((float) $product['price'], 2) ?></span>
                                <a href="<?= BASE_URL ?>pages/product.php?slug=<?= urlencode($product['slug']) ?>" class="btn btn-outline-dark btn-sm">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-light">No products matched your search.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
