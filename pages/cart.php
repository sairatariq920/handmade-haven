<?php

$pageTitle = 'Cart';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$csrf = generate_csrf_token();
// If a product id is provided via GET 'add', add it to the cart then redirect
if (is_logged_in() && isset($_GET['add'])) {
    $prodId = (int) $_GET['add'];
    if ($prodId > 0) {
        $result = add_to_cart((int) $_SESSION['user_id'], $prodId, 1);
        set_flash($result['success'] ? 'success' : 'danger', $result['message']);
    }
    redirect('pages/cart.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update' && isset($_POST['cart_id'], $_POST['quantity'])) {
            $result = update_cart_quantity((int) $_POST['cart_id'], (int) $_POST['quantity']);
            set_flash($result['success'] ? 'success' : 'danger', $result['message']);
        } elseif ($action === 'remove' && isset($_POST['cart_id'])) {
            $result = remove_from_cart((int) $_POST['cart_id']);
            set_flash($result['success'] ? 'success' : 'danger', $result['message']);
        }
    }
}

$flash = get_flash();
$items = get_cart_items((int) $_SESSION['user_id']);
$totals = calculate_cart_totals((int) $_SESSION['user_id']);
?>

<div class="container py-5">
    <?php if ($flash): ?>
        <div class="alert alert-<?= sanitize_input($flash['type']) ?>"><?= sanitize_input($flash['message']) ?></div>
    <?php endif; ?>
    <h2 class="section-title">Cart</h2>
    <div class="row g-4">
        <div class="col-lg-8">
            <?php if ($items): ?>
                <?php foreach ($items as $item): ?>
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h5><?= sanitize_input($item['name']) ?></h5>
                                <p class="text-muted mb-0">$<?= number_format((float) $item['price'], 2) ?> each</p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <form method="post" class="d-flex align-items-center gap-2">
                                    <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_id" value="<?= (int) $item['id'] ?>">
                                    <input type="number" min="1" name="quantity" class="form-control" style="width:80px" value="<?= (int) $item['quantity'] ?>">
                                    <button class="btn btn-outline-dark btn-sm">Update</button>
                                </form>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_id" value="<?= (int) $item['id'] ?>">
                                    <button class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-light">Your cart is empty.</div>
            <?php endif; ?>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="section-title">Order Summary</h5>
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>$<?= number_format((float) $totals['subtotal'], 2) ?></span></div>
                    <div class="d-flex justify-content-between"><span>Shipping</span><span>$<?= number_format((float) $totals['shipping'], 2) ?></span></div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>$<?= number_format((float) $totals['total'], 2) ?></span></div>
                    <?php if ($items): ?>
                        <a href="<?= BASE_URL ?>pages/checkout.php" class="btn btn-dark w-100 mt-3">Proceed to Checkout</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
