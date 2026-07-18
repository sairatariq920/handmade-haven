<?php

$pageTitle = 'Manage Orders';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/admin-header.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$conn = db_connect();
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? 'pending');
    $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
    $stmt->close();
    $success = 'Order updated.';
}

$orders = $conn ? $conn->query('SELECT o.id, o.order_number, o.total_amount, o.status, o.created_at, u.full_name FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC')->fetch_all(MYSQLI_ASSOC) : [];
$statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
?>

<div class="container py-4">
    <h2 class="section-title">Orders</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-striped">
                <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= sanitize_input($order['order_number']) ?></td>
                            <td><?= sanitize_input($order['full_name'] ?? '') ?></td>
                            <td>$<?= number_format((float) $order['total_amount'], 2) ?></td>
                            <td><?= sanitize_input($order['status']) ?></td>
                            <td>
                                <form method="post" class="d-flex gap-2">
                                    <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                                    <select name="status" class="form-select form-select-sm">
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= sanitize_input($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= ucwords($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-dark btn-sm">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/admin-footer.php'; ?>
