<?php

$pageTitle = 'Admin Dashboard';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/admin-header.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$conn = db_connect();
$stats = [
    'products' => 0,
    'orders' => 0,
    'customers' => 0,
    'revenue' => 0
];

if ($conn) {
    $stats['products'] = (int) $conn->query('SELECT COUNT(*) FROM products')->fetch_row()[0];
    $stats['orders'] = (int) $conn->query('SELECT COUNT(*) FROM orders')->fetch_row()[0];
    $stats['customers'] = (int) $conn->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
    $revenue = $conn->query('SELECT COALESCE(SUM(total_amount), 0) FROM orders')->fetch_row()[0];
    $stats['revenue'] = (float) $revenue;
}
?>

<div class="container py-4">
    <h2 class="section-title">Dashboard</h2>
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Revenue</h6>
                    <h3>$<?= number_format($stats['revenue'], 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Total Orders</h6>
                    <h3><?= $stats['orders'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Total Customers</h6>
                    <h3><?= $stats['customers'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Products</h6>
                    <h3><?= $stats['products'] ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/admin-footer.php'; ?>
