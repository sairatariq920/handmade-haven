<?php

$pageTitle = 'Manage Blogs';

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
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $stmt = $conn->prepare('INSERT INTO blogs (title, slug, content, created_at) VALUES (?, ?, ?, NOW())');
        $stmt->bind_param('sss', $title, $slug, $content);
        $stmt->execute();
        $stmt->close();
        $success = 'Blog added.';
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM blogs WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $success = 'Blog deleted.';
    }
}

$blogs = $conn ? $conn->query('SELECT id, title, slug, created_at FROM blogs ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="container py-4">
    <h2 class="section-title">Blogs</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h5>Add Blog</h5>
            <form method="post">
                <input type="hidden" name="action" value="add">
                <div class="row g-3">
                    <div class="col-md-4"><input type="text" name="title" class="form-control" placeholder="Title" required></div>
                    <div class="col-md-4"><input type="text" name="slug" class="form-control" placeholder="Slug" required></div>
                    <div class="col-md-4"><textarea name="content" class="form-control" placeholder="Content" required></textarea></div>
                </div>
                <button class="btn btn-dark mt-3">Save Blog</button>
            </form>
        </div>
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-striped">
                <thead><tr><th>Title</th><th>Slug</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($blogs as $blog): ?>
                        <tr>
                            <td><?= sanitize_input($blog['title']) ?></td>
                            <td><?= sanitize_input($blog['slug']) ?></td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $blog['id'] ?>">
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
