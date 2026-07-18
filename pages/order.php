<?php

$pageTitle = 'Order Details';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    redirect('pages/orders.php');
}

// Fetch order and ensure it belongs to the logged-in user
$conn = db_connect();
$stmt = $conn->prepare('SELECT id, order_number, total_amount, status, payment_method, created_at FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    set_flash('danger', 'Order not found.');
    redirect('pages/orders.php');
}

$items = get_order_items($order['id']);
?>

<div class="container py-5">
    <h2 class="section-title">Order Details</h2>
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <h5>Order #<?= sanitize_input($order['order_number']) ?></h5>
                    <div class="text-muted">Placed on <?= sanitize_input($order['created_at']) ?></div>
                    <div class="mt-2">Payment: <?= sanitize_input($order['payment_method']) ?></div>
                </div>
                <div class="text-end">
                    <div class="badge bg-secondary text-white"><?= sanitize_input(ucfirst($order['status'])) ?></div>
                    <div class="fw-bold mt-2">$<?= number_format((float) $order['total_amount'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h5 class="mb-3">Items</h5>
            <?php if ($items): ?>
                <ul class="list-group mb-3">
                    <?php foreach ($items as $it): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <?= sanitize_input($it['name']) ?> <br>
                                <small class="text-muted">Quantity: <?= (int) $it['quantity'] ?> × $<?= number_format((float) $it['unit_price'], 2) ?></small>
                            </div>
                            <div class="fw-bold">$<?= number_format((float) $it['unit_price'] * (int) $it['quantity'], 2) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="alert alert-light">No items found for this order.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php';
