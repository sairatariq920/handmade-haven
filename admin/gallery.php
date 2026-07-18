<?php

$pageTitle = 'Gallery';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/admin-header.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$conn = db_connect();
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['images']['name'][0])) {
    foreach ($_FILES['images']['tmp_name'] as $index => $tmpName) {
        if (!empty($_FILES['images']['name'][$index])) {
            $extension = pathinfo($_FILES['images']['name'][$index], PATHINFO_EXTENSION);
            $filename = 'gallery_' . time() . '_' . $index . '.' . $extension;
            move_uploaded_file($tmpName, __DIR__ . '/uploads/' . $filename);
            $stmt = $conn->prepare('INSERT INTO gallery (title, image_path, created_at) VALUES (?, ?, NOW())');
            $stmt->bind_param('ss', $_FILES['images']['name'][$index], $filename);
            $stmt->execute();
            $stmt->close();
        }
    }
    $success = 'Images uploaded successfully.';
}

$images = $conn ? $conn->query('SELECT id, title, image_path FROM gallery ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="container py-4">
    <h2 class="section-title">Gallery</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h5>Upload Images</h5>
            <form method="post" enctype="multipart/form-data">
                <input type="file" name="images[]" class="form-control" multiple required>
                <button class="btn btn-dark mt-3">Upload</button>
            </form>
        </div>
    </div>
    <div class="row g-3">
        <?php foreach ($images as $image): ?>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <img src="<?= BASE_URL ?>admin/uploads/<?= sanitize_input($image['image_path']) ?>" class="card-img-top" alt="">
                    <div class="card-body">
                        <p class="mb-0"><?= sanitize_input($image['title'] ?? '') ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/partials/admin-footer.php'; ?>
