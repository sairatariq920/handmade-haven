<?php

$pageTitle = 'Manage Products';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/admin-header.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$conn = db_connect();
$errors = [];
$success = '';
$editingProduct = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);
        $featured = !empty($_POST['featured']) ? 1 : 0;
        $status = !empty($_POST['status']) ? 1 : 0;
        $stmt = $conn->prepare('INSERT INTO products (category_id, name, slug, description, price, stock, featured, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->bind_param('isssdiii', $categoryId, $name, $slug, $description, $price, $stock, $featured, $status);
        if ($stmt->execute()) {
            $productId = $stmt->insert_id;
            if (!empty($_FILES['images']['name'][0])) {
                $uploadSub = 'products/';
                $uploadDir = rtrim(UPLOAD_DIR, '/') . '/' . $uploadSub;
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
                        $errors[] = 'Unable to create upload directory.';
                    }
                }

                foreach ($_FILES['images']['name'] as $index => $origName) {
                    $err = $_FILES['images']['error'][$index] ?? UPLOAD_ERR_NO_FILE;
                    if ($err !== UPLOAD_ERR_OK) {
                        $errors[] = 'Upload error for file ' . sanitize_input($origName) . ': ' . $err;
                        continue;
                    }

                    $tmpName = $_FILES['images']['tmp_name'][$index] ?? null;
                    if (empty($tmpName) || !is_uploaded_file($tmpName)) {
                        $errors[] = 'No valid uploaded file for ' . sanitize_input($origName);
                        continue;
                    }

                    $extension = pathinfo($origName, PATHINFO_EXTENSION);
                    $filename = 'product_' . $productId . '_' . time() . '_' . $index . '.' . $extension;
                    $target = $uploadDir . $filename;
                    if (move_uploaded_file($tmpName, $target)) {
                        $storedPath = $uploadSub . $filename; // store relative to assets/uploads/
                        $imgStmt = $conn->prepare('INSERT INTO product_images (product_id, image_path, is_main) VALUES (?, ?, 0)');
                        $imgStmt->bind_param('is', $productId, $storedPath);
                        $imgStmt->execute();
                        $imgStmt->close();
                    } else {
                        $errors[] = 'Failed to save uploaded file ' . sanitize_input($origName);
                        error_log('Failed to move uploaded file to ' . $target);
                    }
                }
            }
            $success = 'Product created successfully.';
        } else {
            $errors[] = 'Unable to create product: ' . sanitize_input($stmt->error);
            error_log('Product insert failed: ' . $stmt->error);
        }
        $stmt->close();
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);
        $featured = !empty($_POST['featured']) ? 1 : 0;
        $status = !empty($_POST['status']) ? 1 : 0;

        $stmt = $conn->prepare('UPDATE products SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, stock = ?, featured = ?, status = ? WHERE id = ?');
        $stmt->bind_param('isssdiiii', $categoryId, $name, $slug, $description, $price, $stock, $featured, $status, $id);
        if ($stmt->execute()) {
            if (!empty($_FILES['images']['name'][0])) {
                $uploadSub = 'products/';
                $uploadDir = rtrim(UPLOAD_DIR, '/') . '/' . $uploadSub;
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
                        $errors[] = 'Unable to create upload directory.';
                    }
                }

                foreach ($_FILES['images']['name'] as $index => $origName) {
                    $err = $_FILES['images']['error'][$index] ?? UPLOAD_ERR_NO_FILE;
                    if ($err !== UPLOAD_ERR_OK) {
                        $errors[] = 'Upload error for file ' . sanitize_input($origName) . ': ' . $err;
                        continue;
                    }

                    $tmpName = $_FILES['images']['tmp_name'][$index] ?? null;
                    if (empty($tmpName) || !is_uploaded_file($tmpName)) {
                        $errors[] = 'No valid uploaded file for ' . sanitize_input($origName);
                        continue;
                    }

                    $extension = pathinfo($origName, PATHINFO_EXTENSION);
                    $filename = 'product_' . $id . '_' . time() . '_' . $index . '.' . $extension;
                    $target = $uploadDir . $filename;
                    if (move_uploaded_file($tmpName, $target)) {
                        $storedPath = $uploadSub . $filename;
                        $imgStmt = $conn->prepare('INSERT INTO product_images (product_id, image_path, is_main) VALUES (?, ?, 0)');
                        $imgStmt->bind_param('is', $id, $storedPath);
                        $imgStmt->execute();
                        $imgStmt->close();
                    } else {
                        $errors[] = 'Failed to save uploaded file ' . sanitize_input($origName);
                        error_log('Failed to move uploaded file to ' . $target);
                    }
                }
            }
            $success = 'Product updated successfully.';
        } else {
            $errors[] = 'Unable to update product: ' . sanitize_input($stmt->error);
            error_log('Product update failed: ' . $stmt->error);
        }
        $stmt->close();
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $success = 'Product deleted.';
    }
}

if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, category_id, name, slug, description, price, stock, featured, status FROM products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $editingProduct = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$categories = [];
if ($conn) {
    // Ensure there is at least one category to avoid foreign key constraint errors
    try {
        $catCountRes = $conn->query("SELECT COUNT(*) AS cnt FROM categories");
        $catCount = $catCountRes ? $catCountRes->fetch_assoc()['cnt'] : 0;
        if ((int)$catCount === 0) {
            $conn->query("INSERT INTO categories (name, slug, created_at) VALUES ('Uncategorized', 'uncategorized', NOW())");
        }
    } catch (Exception $e) {
        error_log('Category check failed: ' . $e->getMessage());
    }

    $categories = $conn->query('SELECT id, name FROM categories ORDER BY name ASC')->fetch_all(MYSQLI_ASSOC);
}
$products = $conn ? $conn->query('SELECT p.id, p.name, p.slug, p.price, p.stock, p.featured, p.status, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="container py-4">
    <h2 class="section-title">Products</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?= sanitize_input($errors[0]) ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h5><?= $editingProduct ? 'Edit Product' : 'Add Product' ?></h5>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?= $editingProduct ? 'update' : 'add' ?>">
                <?php if ($editingProduct): ?>
                    <input type="hidden" name="id" value="<?= (int) $editingProduct['id'] ?>">
                <?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Product name" value="<?= sanitize_input($editingProduct['name'] ?? '') ?>" required></div>
                    <div class="col-md-3"><input type="text" name="slug" class="form-control" placeholder="Slug" value="<?= sanitize_input($editingProduct['slug'] ?? '') ?>" required></div>
                    <div class="col-md-3">
                        <select name="category_id" class="form-select">
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= isset($editingProduct['category_id']) && $editingProduct['category_id'] === $category['id'] ? 'selected' : '' ?>><?= sanitize_input($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><input type="number" step="0.01" name="price" class="form-control" placeholder="Price" value="<?= sanitize_input($editingProduct['price'] ?? '') ?>" required></div>
                    <div class="col-md-3"><input type="number" name="stock" class="form-control" placeholder="Stock" value="<?= sanitize_input($editingProduct['stock'] ?? '') ?>" required></div>
                    <div class="col-md-6"><textarea name="description" class="form-control" placeholder="Description"><?= sanitize_input($editingProduct['description'] ?? '') ?></textarea></div>
                    <div class="col-md-3">
                        <label class="form-check-label"><input type="checkbox" name="featured" value="1" <?= !empty($editingProduct['featured']) ? 'checked' : '' ?>> Featured</label><br>
                        <label class="form-check-label"><input type="checkbox" name="status" value="1" <?= !empty($editingProduct['status']) ? 'checked' : '' ?>> Visible</label>
                    </div>
                    <div class="col-md-12"><input type="file" name="images[]" class="form-control" multiple></div>
                </div>
                <button class="btn btn-dark mt-3"><?= $editingProduct ? 'Update Product' : 'Save Product' ?></button>
                <?php if ($editingProduct): ?>
                    <a href="<?= BASE_URL ?>admin/products.php" class="btn btn-outline-secondary mt-3">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Featured</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= sanitize_input($product['name']) ?></td>
                            <td><?= sanitize_input($product['category_name'] ?? '') ?></td>
                            <td>$<?= number_format((float) $product['price'], 2) ?></td>
                            <td><?= (int) $product['stock'] ?></td>
                            <td><?= (int) $product['featured'] ? 'Yes' : 'No' ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>admin/products.php?edit=<?= (int) $product['id'] ?>" class="btn btn-outline-primary btn-sm">Edit</a>
                                <form method="post" class="d-inline ms-1">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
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
