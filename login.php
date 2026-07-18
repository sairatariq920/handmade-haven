<?php

$pageTitle = 'Login';

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $rememberMe = !empty($_POST['remember_me']);

        $result = login_user($email, $password, $rememberMe);
        if ($result['success']) {
            set_flash('success', $result['message']);
            $redirect = $_POST['redirect'] ?? ($_GET['redirect'] ?? null);
            if (!empty($redirect)) {
                // Ensure redirect is a relative path within the app
                $redirect = ltrim($redirect, '/');
                redirect($redirect);
            }
            redirect('index.php');
        }

        $errors[] = $result['message'];
    }
}

$flash = get_flash();
$csrf = generate_csrf_token();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="section-title mb-3">Login</h2>
                    <p class="text-muted">Access your account and continue shopping.</p>
                    <?php if ($flash): ?>
                        <div class="alert alert-<?= sanitize_input($flash['type']) ?>"><?= sanitize_input($flash['message']) ?></div>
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
                        <?php if (!empty($_GET['redirect'])): ?>
                            <input type="hidden" name="redirect" value="<?= sanitize_input($_GET['redirect']) ?>">
                        <?php endif; ?>
                        <input type="hidden" name="csrf_token" value="<?= sanitize_input($csrf) ?>">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="remember_me" id="remember_me">
                            <label class="form-check-label" for="remember_me">Remember me</label>
                        </div>
                        <button type="submit" class="btn btn-dark">Sign In</button>
                        <a href="<?= BASE_URL ?>forgot-password.php" class="btn btn-link">Forgot password?</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
