<?php

$pageTitle = 'Product Details';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

$slug = $_GET['slug'] ?? '';
$product = get_product_by_slug($slug);
if (!$product) {
    redirect('pages/shop.php');
}

$images = get_product_images((int) $product['id']);
$related = get_related_products((int) $product['id'], (int) $product['category_id']);
$csrf = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'wishlist') {
            $result = add_to_wishlist((int) $_SESSION['user_id'], (int) $product['id']);
            set_flash($result['success'] ? 'success' : 'danger', $result['message']);
        } elseif ($action === 'cart') {
            $result = add_to_cart((int) $_SESSION['user_id'], (int) $product['id'], 1);
            if ($result['success']) {
                set_flash('success', $result['message']);
                redirect('pages/cart.php');
            }
            set_flash('danger', $result['message']);
        }
    }
}

$flash = get_flash();
?>

<div class="container py-5">
    <?php if ($flash): ?>
        <div class="alert alert-<?= sanitize_input($flash['type']) ?>"><?= sanitize_input($flash['message']) ?></div>
    <?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <?php if (!empty($images)): ?>
                        <div class="row g-2">
                            <?php foreach ($images as $image): ?>
                                <div class="col-4">
                                    <div class="product-gallery-thumb rounded">
                                        <img src="<?= BASE_URL ?>assets/uploads/<?= sanitize_input($image['image_path']) ?>" class="img-fluid" alt="">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-5 text-center text-muted">No gallery images available.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <h2 class="section-title"><?= sanitize_input($product['name']) ?></h2>
            <p class="text-muted">Category: <?= sanitize_input($product['category_name'] ?? 'Uncategorized') ?></p>
            <p><?= sanitize_input($product['description'] ?? '') ?></p>
            <h3 class="text-dark">$<?= number_format((float) $product['price'], 2) ?></h3>
            <p class="text-muted">In stock: <?= (int) $product['stock'] ?></p>
            <?php
                $currentPath = 'pages/product.php?slug=' . urlencode($slug);
                $loginWithReturn = BASE_URL . 'login.php?redirect=' . urlencode($currentPath);
                // For guests who click "Add to Cart" we want them to login and be
                // redirected to the cart page where the item will be added automatically.
                $loginWithCart = BASE_URL . 'login.php?redirect=' . urlencode('pages/cart.php?add=' . (int)$product['id']);
            ?>
            <?php if (is_logged_in()): ?>
                <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                    <button type="submit" name="action" value="wishlist" class="btn btn-outline-dark">Add to Wishlist</button>
                    <button type="submit" name="action" value="cart" class="btn btn-dark">Add to Cart</button>
                </form>
            <?php else: ?>
                <a href="<?= sanitize_input($loginWithReturn) ?>" class="btn btn-outline-dark">Add to Wishlist</a>
                <a href="<?= sanitize_input($loginWithCart) ?>" class="btn btn-dark">Add to Cart</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-5">
        <h4 class="section-title">Related Products</h4>
        <div class="row g-4">
            <?php foreach ($related as $item): ?>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body">
                            <h5><?= sanitize_input($item['name']) ?></h5>
                            <p class="text-muted">$<?= number_format((float) $item['price'], 2) ?></p>
                            <a href="<?= BASE_URL ?>pages/product.php?slug=<?= urlencode($item['slug']) ?>" class="btn btn-outline-dark btn-sm">View Product</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
