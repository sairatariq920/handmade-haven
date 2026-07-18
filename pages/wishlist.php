<?php

$pageTitle = 'Wishlist';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$csrf = generate_csrf_token();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'remove' && isset($_POST['wishlist_id'])) {
            $result = remove_from_wishlist((int) $_SESSION['user_id'], (int) $_POST['wishlist_id']);
            set_flash($result['success'] ? 'success' : 'danger', $result['message']);
        }
    }
}

$flash = get_flash();
$items = get_wishlist_items((int) $_SESSION['user_id']);
?>

<div class="container py-5">
    <?php if ($flash): ?>
        <div class="alert alert-<?= sanitize_input($flash['type']) ?>"><?= sanitize_input($flash['message']) ?></div>
    <?php endif; ?>
    <h2 class="section-title">Wishlist</h2>
    <div class="row g-4">
        <?php if ($items): ?>
            <?php foreach ($items as $item): ?>
                <div class="col-md-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h5><?= sanitize_input($item['name']) ?></h5>
                                <p class="text-muted mb-0">$<?= number_format((float) $item['price'], 2) ?></p>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="<?= BASE_URL ?>pages/product.php?slug=<?= urlencode($item['slug']) ?>" class="btn btn-outline-dark btn-sm">View</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="wishlist_id" value="<?= (int) $item['id'] ?>">
                                    <button class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-light">Your wishlist is empty.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
