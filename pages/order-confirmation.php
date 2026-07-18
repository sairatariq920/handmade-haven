<?php

$pageTitle = 'Order Confirmation';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php');
}
?>

<div class="container py-5">
    <div class="card shadow-sm border-0">
        <div class="card-body p-5 text-center">
            <h2 class="section-title">Thank you for your order!</h2>
            <p class="text-muted">Your order has been received and is being prepared for delivery.</p>
            <a href="<?= BASE_URL ?>index.php" class="btn btn-dark">Continue Shopping</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
