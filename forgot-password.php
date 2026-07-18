<?php

$pageTitle = 'Forgot Password';

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $result = initiate_password_reset($email);
        if ($result['success']) {
            $message = $result['message'] . ' ' . BASE_URL . 'reset-password.php?token=' . urlencode($result['token']);
        } else {
            $errors[] = $result['message'];
        }
    }
}

$csrf = generate_csrf_token();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="section-title mb-3">Forgot Password</h2>
                    <p class="text-muted">Enter your email and we will prepare a reset link.</p>
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?= sanitize_input($message) ?></div>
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
                    <form method="post" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-dark">Send Reset Link</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
