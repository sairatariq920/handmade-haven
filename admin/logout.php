<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

session_unset();
session_destroy();
redirect('admin/login.php');
