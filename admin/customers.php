<?php

$pageTitle = 'Manage Customers';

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
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $success = 'Customer deleted.';
}

$customers = $conn ? $conn->query('SELECT id, full_name, email, phone, address, created_at FROM users ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="container py-4">
    <h2 class="section-title">Customers</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-striped">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Joined</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?= sanitize_input($customer['full_name']) ?></td>
                            <td><?= sanitize_input($customer['email']) ?></td>
                            <td><?= sanitize_input($customer['phone'] ?? '') ?></td>
                            <td><?= sanitize_input($customer['address'] ?? '') ?></td>
                            <td><?= sanitize_input($customer['created_at']) ?></td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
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
