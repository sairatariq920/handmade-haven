<?php

declare(strict_types=1);
session_start();

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/SAIJA/handmade-haven/');
}

if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'Saija');
}

if (!defined('SITE_TAGLINE')) {
    define('SITE_TAGLINE', 'Handcrafted treasures for every home');
}

if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', APP_ROOT . '/assets/uploads/');
}

if (!defined('IMAGE_DIR')) {
    define('IMAGE_DIR', APP_ROOT . '/assets/images/');
}

if (!defined('PROFILE_IMAGE_DIR')) {
    define('PROFILE_IMAGE_DIR', UPLOAD_DIR . 'profile_pictures/');
}

if (!defined('COOKIE_NAME')) {
    define('COOKIE_NAME', 'handmade_haven_remember');
}
