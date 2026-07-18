<?php

$pageTitle = 'Checkout';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$items = get_cart_items((int) $_SESSION['user_id']);
if (empty($items)) {
    redirect('pages/cart.php');
}

$totals = calculate_cart_totals((int) $_SESSION['user_id']);
$csrf = generate_csrf_token();
$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $billingAddress = trim($_POST['billing_address'] ?? '');
        $shippingAddress = trim($_POST['shipping_address'] ?? '');
        $paymentMethod = $_POST['payment_method'] ?? 'cash_on_delivery';

        if ($billingAddress === '' || $shippingAddress === '') {
            $errors[] = 'Please enter both billing and shipping addresses.';
        } else {
            $result = place_order((int) $_SESSION['user_id'], ['status' => 'pending', 'payment_method' => $paymentMethod]);
            if ($result['success']) {
                $message = 'Order placed successfully! Your order number is ' . sanitize_input($result['order_number']);
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}
?>

<div class="container py-5">
    <h2 class="section-title">Checkout</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= sanitize_input($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="section-title">Shipping & Billing</h4>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                        <div class="mb-3">
                            <label class="form-label">Billing Address</label>
                            <textarea name="billing_address" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Shipping Address</label>
                            <textarea name="shipping_address" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="cash_on_delivery">Cash on Delivery</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <button class="btn btn-dark">Place Order</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="section-title">Order Summary</h4>
                    <?php foreach ($items as $item): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?= sanitize_input($item['name']) ?> × <?= (int) $item['quantity'] ?></span>
                            <span>$<?= number_format((float) $item['price'] * (int) $item['quantity'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>$<?= number_format((float) $totals['subtotal'], 2) ?></span></div>
                    <div class="d-flex justify-content-between"><span>Shipping</span><span>$<?= number_format((float) $totals['shipping'], 2) ?></span></div>
                    <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>$<?= number_format((float) $totals['total'], 2) ?></span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
