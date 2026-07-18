<?php

$pageTitle = 'Manage Categories';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/admin-header.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$conn = db_connect();
$errors = [];
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $stmt = $conn->prepare('INSERT INTO categories (name, slug, description, created_at) VALUES (?, ?, ?, NOW())');
        $stmt->bind_param('sss', $name, $slug, $description);
        $stmt->execute();
        $stmt->close();
        $success = 'Category added.';
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $success = 'Category deleted.';
    }
}

$categories = $conn ? $conn->query('SELECT id, name, slug, description FROM categories ORDER BY name ASC')->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="container py-4">
    <h2 class="section-title">Categories</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?= sanitize_input($errors[0]) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h5>Add Category</h5>
            <form method="post">
                <input type="hidden" name="action" value="add">
                <div class="row g-3">
                    <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Category name" required></div>
                    <div class="col-md-3"><input type="text" name="slug" class="form-control" placeholder="Slug" required></div>
                    <div class="col-md-6"><input type="text" name="description" class="form-control" placeholder="Description"></div>
                </div>
                <button class="btn btn-dark mt-3">Save Category</button>
            </form>
        </div>
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-striped">
                <thead><tr><th>Name</th><th>Slug</th><th>Description</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= sanitize_input($category['name']) ?></td>
                            <td><?= sanitize_input($category['slug']) ?></td>
                            <td><?= sanitize_input($category['description'] ?? '') ?></td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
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
