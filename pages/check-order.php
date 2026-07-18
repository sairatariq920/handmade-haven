<?php

$pageTitle = 'Check Order Status';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

$orderNumber = trim($_GET['order_number'] ?? '');
$email = trim($_GET['email'] ?? '');
$errors = [];
$order = null;
$items = [];

// If user is logged in and no query provided, redirect to My Orders
if (is_logged_in() && empty($orderNumber) && empty($email)) {
    redirect('pages/orders.php');
}

if (!empty($orderNumber) && !empty($email)) {
    $conn = db_connect();
    if ($conn !== false) {
        $stmt = $conn->prepare('SELECT o.id, o.order_number, o.total_amount, o.status, o.payment_method, o.created_at, u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.order_number = ? LIMIT 1');
        $stmt->bind_param('s', $orderNumber);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order || strtolower(trim($order['email'])) !== strtolower(trim($email))) {
            $errors[] = 'No order found matching that order number and email.';
            $order = null;
        } else {
            $items = get_order_items((int) $order['id']);
        }
    } else {
        $errors[] = 'Database connection unavailable.';
    }
}
?>

<div class="container py-5">
    <h2 class="section-title">Check Order Status</h2>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <p class="text-muted">Enter your order number and the email used when placing the order to view status and details.</p>
            <form method="get" class="row g-2">
                <div class="col-md-5">
                    <input type="text" name="order_number" class="form-control" placeholder="Order #" value="<?= sanitize_input($orderNumber) ?>" required>
                </div>
                <div class="col-md-5">
                    <input type="email" name="email" class="form-control" placeholder="Email" value="<?= sanitize_input($email) ?>" required>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-dark w-100">Lookup</button>
                </div>
            </form>
            <?php if ($errors): ?>
                <div class="alert alert-danger mt-3">
                    <?php foreach ($errors as $e): ?>
                        <div><?= sanitize_input($e) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($order): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Order #<?= sanitize_input($order['order_number']) ?></h5>
                        <div class="text-muted">Placed on <?= sanitize_input($order['created_at']) ?></div>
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
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php';
