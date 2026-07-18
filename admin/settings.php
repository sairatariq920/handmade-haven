<?php

$pageTitle = 'Website Settings';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/admin-header.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$conn = db_connect();
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'site_name' => trim($_POST['site_name'] ?? ''),
        'site_tagline' => trim($_POST['site_tagline'] ?? ''),
        'contact_email' => trim($_POST['contact_email'] ?? ''),
        'social_links' => trim($_POST['social_links'] ?? '')
    ];
    foreach ($settings as $key => $value) {
        $stmt = $conn->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        $stmt->bind_param('ss', $key, $value);
        $stmt->execute();
        $stmt->close();
    }
    $success = 'Settings saved.';
}

$settings = [];
if ($conn) {
    $result = $conn->query('SELECT setting_key, setting_value FROM settings');
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<div class="container py-4">
    <h2 class="section-title">Settings</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize_input($success) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="post">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Site Name</label><input type="text" name="site_name" class="form-control" value="<?= sanitize_input($settings['site_name'] ?? SITE_NAME) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Site Tagline</label><input type="text" name="site_tagline" class="form-control" value="<?= sanitize_input($settings['site_tagline'] ?? SITE_TAGLINE) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Contact Email</label><input type="email" name="contact_email" class="form-control" value="<?= sanitize_input($settings['contact_email'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Social Links</label><input type="text" name="social_links" class="form-control" value="<?= sanitize_input($settings['social_links'] ?? '') ?>"></div>
                </div>
                <button class="btn btn-dark mt-3">Save Settings</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/admin-footer.php'; ?>
