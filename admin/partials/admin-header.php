<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= sanitize_input($pageTitle ?? SITE_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>admin/dashboard.php">Admin Panel</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/categories.php">Categories</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/customers.php">Customers</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/reviews.php">Reviews</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/blogs.php">Blogs</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/gallery.php">Gallery</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/settings.php">Settings</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="bg-light min-vh-100">
