<?php

$pageTitle = 'My Orders';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php?redirect=pages/orders.php');
}

$orders = get_user_orders((int) $_SESSION['user_id']);
$csrf = generate_csrf_token();
?>

<div class="container py-5">
    <h2 class="section-title">My Orders</h2>
    <?php if (empty($orders)): ?>
        <div class="alert alert-light">You have not placed any orders yet.</div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($orders as $order): ?>
                <a href="<?= BASE_URL ?>pages/order.php?id=<?= (int) $order['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Order #<?= sanitize_input($order['order_number']) ?></strong>
                        <div class="text-muted">Placed on <?= sanitize_input($order['created_at']) ?></div>
                    </div>
                    <div class="text-end">
                        <div><?= sanitize_input($order['status']) ?></div>
                        <div class="fw-bold mt-1">$<?= number_format((float) $order['total_amount'], 2) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php';
