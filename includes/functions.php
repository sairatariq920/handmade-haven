<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

function sanitize_input(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string) $token);
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_admin_logged_in(): bool
{
    return isset($_SESSION['admin_id']);
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_password_strength(string $password): bool
{
    return strlen($password) >= 8;
}

function ensure_default_admin(): void
{
    $conn = db_connect();
    if ($conn === false) {
        return;
    }

    $email = 'admin@example.com';
    $name = 'Admin User';
    $password = '1122@@';

    $stmt = $conn->prepare('SELECT id, password FROM admins WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($admin === null) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $conn->prepare('INSERT INTO admins (full_name, email, password) VALUES (?, ?, ?)');
        $insert->bind_param('sss', $name, $email, $hash);
        $insert->execute();
        $insert->close();
        return;
    }

    if (!password_verify($password, $admin['password'] ?? '')) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = $conn->prepare('UPDATE admins SET password = ? WHERE id = ?');
        $update->bind_param('si', $hash, $admin['id']);
        $update->execute();
        $update->close();
    }
}

function get_user_by_email(string $email): ?array
{
    $conn = db_connect();
    if ($conn === false) {
        return null;
    }

    $stmt = $conn->prepare('SELECT id, full_name, email, password, phone, address, profile_picture FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    return $user ?: null;
}

function get_user_by_id(int $id): ?array
{
    $conn = db_connect();
    if ($conn === false) {
        return null;
    }

    $stmt = $conn->prepare('SELECT id, full_name, email, phone, address, profile_picture FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    return $user ?: null;
}

function register_user(string $fullName, string $email, string $password, string $phone, string $address): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is currently unavailable.'];
    }

    if (!validate_email($email)) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    if (!validate_password_strength($password)) {
        return ['success' => false, 'message' => 'Password must be at least 8 characters long.'];
    }

    if (get_user_by_email($email) !== null) {
        return ['success' => false, 'message' => 'An account with this email already exists.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO users (full_name, email, password, phone, address, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $stmt->bind_param('sssss', $fullName, $email, $hash, $phone, $address);

    if (!$stmt->execute()) {
        $stmt->close();
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }

    $stmt->close();
    return ['success' => true, 'message' => 'Your account was created successfully. You can now sign in.'];
}

function login_user(string $email, string $password, bool $rememberMe = false): array
{
    $user = get_user_by_email($email);
    if ($user === null) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];

    if ($rememberMe) {
        remember_user((int) $user['id']);
    } else {
        clear_user_remember_token((int) $user['id']);
    }

    return ['success' => true, 'message' => 'Welcome back!'];
}

function logout_user(): void
{
    if (is_logged_in()) {
        clear_user_remember_token((int) $_SESSION['user_id']);
    }

    session_unset();
    session_destroy();
    setcookie(COOKIE_NAME, '', time() - 3600, '/');
}

function remember_user(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));

    $conn = db_connect();
    if ($conn === false) {
        return;
    }

    $stmt = $conn->prepare('UPDATE users SET remember_token = ?, remember_token_expiry = ? WHERE id = ?');
    $stmt->bind_param('ssi', $hash, $expiry, $userId);
    $stmt->execute();
    $stmt->close();

    setcookie(COOKIE_NAME, $token, time() + 2592000, '/');
}

function clear_user_remember_token(int $userId): void
{
    $conn = db_connect();
    if ($conn === false) {
        return;
    }

    $stmt = $conn->prepare('UPDATE users SET remember_token = NULL, remember_token_expiry = NULL WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
}

function auto_login_from_cookie(): void
{
    if (is_logged_in() || empty($_COOKIE[COOKIE_NAME])) {
        return;
    }

    $token = $_COOKIE[COOKIE_NAME];
    $hash = hash('sha256', $token);

    $conn = db_connect();
    if ($conn === false) {
        return;
    }

    $stmt = $conn->prepare('SELECT id, full_name, email FROM users WHERE remember_token = ? AND remember_token_expiry > NOW() LIMIT 1');
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user !== null) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
    }
}

function update_profile(int $userId, string $fullName, string $phone, string $address): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?');
    $stmt->bind_param('sssi', $fullName, $phone, $address, $userId);

    if (!$stmt->execute()) {
        $stmt->close();
        return ['success' => false, 'message' => 'Unable to save your profile right now.'];
    }

    $stmt->close();
    $_SESSION['user_name'] = $fullName;
    return ['success' => true, 'message' => 'Your profile was updated successfully.'];
}

function change_password(int $userId, string $currentPassword, string $newPassword): array
{
    $user = get_user_by_id($userId);
    if ($user === null) {
        return ['success' => false, 'message' => 'User account could not be found.'];
    }

    if (!password_verify($currentPassword, get_user_by_id($userId)['password'] ?? '')) {
        return ['success' => false, 'message' => 'Your current password is incorrect.'];
    }

    if (!validate_password_strength($newPassword)) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long.'];
    }

    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
    $stmt->bind_param('si', $hash, $userId);

    if (!$stmt->execute()) {
        $stmt->close();
        return ['success' => false, 'message' => 'Unable to update your password.'];
    }

    $stmt->close();
    return ['success' => true, 'message' => 'Your password was changed successfully.'];
}

function upload_profile_picture(int $userId, array $file): array
{
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Please choose an image to upload.'];
    }

    $allowed = ['image/png', 'image/jpeg', 'image/webp'];
    if (!in_array($file['type'] ?? '', $allowed, true)) {
        return ['success' => false, 'message' => 'Only PNG, JPG, or WebP images are allowed.'];
    }

    if (!is_dir(PROFILE_IMAGE_DIR)) {
        mkdir(PROFILE_IMAGE_DIR, 0777, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'user_' . $userId . '_' . time() . '.' . $extension;
    $target = PROFILE_IMAGE_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['success' => false, 'message' => 'The profile image could not be uploaded.'];
    }

    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('UPDATE users SET profile_picture = ? WHERE id = ?');
    $stmt->bind_param('si', $filename, $userId);
    if (!$stmt->execute()) {
        $stmt->close();
        return ['success' => false, 'message' => 'Unable to save the profile image.'];
    }

    $stmt->close();
    return ['success' => true, 'message' => 'Your profile picture was updated successfully.', 'filename' => $filename];
}

function initiate_password_reset(string $email): array
{
    $user = get_user_by_email($email);
    if ($user === null) {
        return ['success' => false, 'message' => 'No account was found with that email address.'];
    }

    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE id = ?');
    $stmt->bind_param('ssi', $token, $expiresAt, $user['id']);
    $stmt->execute();
    $stmt->close();

    return ['success' => true, 'message' => 'Password reset instructions were prepared. Use this link to continue:', 'token' => $token];
}

function reset_password_with_token(string $token, string $newPassword): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('SELECT id FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW() LIMIT 1');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user === null) {
        return ['success' => false, 'message' => 'This password reset link is invalid or has expired.'];
    }

    if (!validate_password_strength($newPassword)) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long.'];
    }

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $conn->prepare('UPDATE users SET password = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE id = ?');
    $update->bind_param('si', $hash, $user['id']);
    $update->execute();
    $update->close();

    return ['success' => true, 'message' => 'Your password was reset successfully. You can sign in now.'];
}

function get_categories(): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $result = $conn->query('SELECT id, name, slug, description FROM categories ORDER BY name ASC');
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function get_products(array $filters = []): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $query = 'SELECT p.id, p.name, p.slug, p.description, p.price, p.stock, p.featured, c.name AS category_name, p.category_id FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.status = 1';
    $params = [];
    $types = '';

    if (!empty($filters['category_id'])) {
        $query .= ' AND p.category_id = ?';
        $params[] = (int) $filters['category_id'];
        $types .= 'i';
    }

    if (!empty($filters['search'])) {
        $query .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
        $types .= 'ss';
    }

    if (!empty($filters['sort'])) {
        if ($filters['sort'] === 'price_asc') {
            $query .= ' ORDER BY p.price ASC';
        } elseif ($filters['sort'] === 'price_desc') {
            $query .= ' ORDER BY p.price DESC';
        } else {
            $query .= ' ORDER BY p.created_at DESC';
        }
    } else {
        $query .= ' ORDER BY p.created_at DESC';
    }

    $stmt = $conn->prepare($query);
    if ($stmt && $params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $products;
}

function get_product_by_slug(string $slug): ?array
{
    $conn = db_connect();
    if ($conn === false) {
        return null;
    }

    $stmt = $conn->prepare('SELECT p.id, p.name, p.slug, p.description, p.price, p.stock, p.featured, p.category_id, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.status = 1 LIMIT 1');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();

    return $product ?: null;
}

function get_product_images(int $productId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $stmt = $conn->prepare('SELECT image_path, is_main FROM product_images WHERE product_id = ? ORDER BY is_main DESC, id ASC');
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $images = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $images;
}

function get_related_products(int $productId, int $categoryId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $stmt = $conn->prepare('SELECT id, name, slug, price FROM products WHERE category_id = ? AND id != ? AND status = 1 ORDER BY created_at DESC LIMIT 3');
    $stmt->bind_param('ii', $categoryId, $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $products;
}

function get_wishlist_items(int $userId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $stmt = $conn->prepare('SELECT w.id, w.product_id, p.name, p.slug, p.price FROM wishlist w JOIN products p ON p.id = w.product_id WHERE w.user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $items;
}

function add_to_wishlist(int $userId, int $productId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
    $stmt->bind_param('ii', $userId, $productId);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($exists) {
        return ['success' => false, 'message' => 'This product is already in your wishlist.'];
    }

    $insert = $conn->prepare('INSERT INTO wishlist (user_id, product_id, created_at) VALUES (?, ?, NOW())');
    $insert->bind_param('ii', $userId, $productId);
    $insert->execute();
    $insert->close();

    return ['success' => true, 'message' => 'Added to wishlist.'];
}

function remove_from_wishlist(int $userId, int $wishlistId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('DELETE FROM wishlist WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $wishlistId, $userId);
    $stmt->execute();
    $stmt->close();

    return ['success' => true, 'message' => 'Removed from wishlist.'];
}

function get_cart_items(int $userId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $stmt = $conn->prepare('SELECT c.id, c.product_id, c.quantity, p.name, p.slug, p.price, p.stock FROM cart c JOIN products p ON p.id = c.product_id WHERE c.user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $items;
}

function add_to_cart(int $userId, int $productId, int $quantity = 1): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? LIMIT 1');
    $stmt->bind_param('ii', $userId, $productId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $newQuantity = (int) $existing['quantity'] + $quantity;
        $update = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
        $update->bind_param('ii', $newQuantity, $existing['id']);
        $update->execute();
        $update->close();
    } else {
        $insert = $conn->prepare('INSERT INTO cart (user_id, product_id, quantity, created_at) VALUES (?, ?, ?, NOW())');
        $insert->bind_param('iii', $userId, $productId, $quantity);
        $insert->execute();
        $insert->close();
    }

    return ['success' => true, 'message' => 'Added to cart.'];
}

function update_cart_quantity(int $cartId, int $quantity): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
    $stmt->bind_param('ii', $quantity, $cartId);
    $stmt->execute();
    $stmt->close();

    return ['success' => true, 'message' => 'Cart updated.'];
}

function remove_from_cart(int $cartId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $stmt = $conn->prepare('DELETE FROM cart WHERE id = ?');
    $stmt->bind_param('i', $cartId);
    $stmt->execute();
    $stmt->close();

    return ['success' => true, 'message' => 'Item removed from cart.'];
}

function calculate_cart_totals(int $userId): array
{
    $items = get_cart_items($userId);
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += (float) $item['price'] * (int) $item['quantity'];
    }

    $shipping = $subtotal > 0 ? 5.00 : 0.00;
    $total = $subtotal + $shipping;

    return ['subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $total];
}

function place_order(int $userId, array $data): array
{
    $conn = db_connect();
    if ($conn === false) {
        return ['success' => false, 'message' => 'Database connection is unavailable.'];
    }

    $items = get_cart_items($userId);
    if (empty($items)) {
        return ['success' => false, 'message' => 'Your cart is empty.'];
    }

    $totals = calculate_cart_totals($userId);
    $orderNumber = 'ORD-' . date('YmdHis') . '-' . $userId;

    $stmt = $conn->prepare('INSERT INTO orders (user_id, order_number, total_amount, status, payment_method, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $stmt->bind_param('isiss', $userId, $orderNumber, $totals['total'], $data['status'], $data['payment_method']);
    $stmt->execute();
    $orderId = $stmt->insert_id;
    $stmt->close();

    foreach ($items as $item) {
        $itemStmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
        $unitPrice = (float) $item['price'];
        $itemStmt->bind_param('iiid', $orderId, $item['product_id'], $item['quantity'], $unitPrice);
        $itemStmt->execute();
        $itemStmt->close();
    }

    $clearCart = $conn->prepare('DELETE FROM cart WHERE user_id = ?');
    $clearCart->bind_param('i', $userId);
    $clearCart->execute();
    $clearCart->close();

    return ['success' => true, 'message' => 'Order placed successfully.', 'order_id' => $orderId, 'order_number' => $orderNumber];
}

function get_user_orders(int $userId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $stmt = $conn->prepare('SELECT id, order_number, total_amount, status, payment_method, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $res ?: [];
}

function get_order_items(int $orderId): array
{
    $conn = db_connect();
    if ($conn === false) {
        return [];
    }

    $stmt = $conn->prepare('SELECT oi.id, oi.product_id, p.name, p.slug, oi.quantity, oi.unit_price FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $res ?: [];
}
