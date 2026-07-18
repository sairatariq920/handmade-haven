<?php

$pageTitle = 'Manage Reviews';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/admin-header.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$conn = db_connect();
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $stmt = $conn->prepare('DELETE FROM reviews WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $success = 'Review deleted.';
    }
}

$reviews = $conn ? $conn->query('SELECT r.id, r.rating, r.comment, p.name AS product_name, u.full_name FROM reviews r LEFT JOIN products p ON p.id = r.product_id LEFT JOIN users u ON u.id = r.user_id ORDER BY r.id DESC')->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="container py-4">
    <h2 class="section-title">Reviews</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-striped">
                <thead><tr><th>Product</th><th>User</th><th>Rating</th><th>Comment</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                        <tr>
                            <td><?= sanitize_input($review['product_name'] ?? '') ?></td>
                            <td><?= sanitize_input($review['full_name'] ?? '') ?></td>
                            <td><?= (int) $review['rating'] ?></td>
                            <td><?= sanitize_input($review['comment'] ?? '') ?></td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                    <button class="btn btn-danger btn-sm">Delete</button>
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
