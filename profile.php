<?php

$pageTitle = 'My Profile';

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user = get_user_by_id((int) $_SESSION['user_id']);
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_profile') {
            $result = update_profile((int) $_SESSION['user_id'], trim($_POST['full_name'] ?? ''), trim($_POST['phone'] ?? ''), trim($_POST['address'] ?? ''));
            $success = $result['message'];
            if (!$result['success']) {
                $errors[] = $result['message'];
            }
        } elseif ($action === 'change_password') {
            $result = change_password((int) $_SESSION['user_id'], $_POST['current_password'] ?? '', $_POST['new_password'] ?? '');
            $success = $result['message'];
            if (!$result['success']) {
                $errors[] = $result['message'];
            }
        } elseif ($action === 'upload_picture' && isset($_FILES['profile_picture'])) {
            $result = upload_profile_picture((int) $_SESSION['user_id'], $_FILES['profile_picture']);
            $success = $result['message'];
            if (!$result['success']) {
                $errors[] = $result['message'];
            }
        }
    }
}

$csrf = generate_csrf_token();
?>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 text-center">
                    <h4 class="section-title"><?= sanitize_input($user['full_name'] ?? $_SESSION['user_name']) ?></h4>
                    <p class="text-muted mb-3"><?= sanitize_input($user['email'] ?? $_SESSION['user_email']) ?></p>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                        <input type="hidden" name="action" value="upload_picture">
                        <input type="file" name="profile_picture" class="form-control mb-3" accept="image/png,image/jpeg,image/webp">
                        <button class="btn btn-dark btn-sm">Upload Picture</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h4 class="section-title">Edit Profile</h4>
                    <a href="<?= BASE_URL ?>pages/orders.php" class="btn btn-outline-dark mb-3">My Orders</a>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= sanitize_input($success) ?></div>
                    <?php endif; ?>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= sanitize_input($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?= sanitize_input($user['full_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?= sanitize_input($user['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="3"><?= sanitize_input($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <button class="btn btn-dark mt-3">Save Profile</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="section-title">Change Password</h4>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <button class="btn btn-dark">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
