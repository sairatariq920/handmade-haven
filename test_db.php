<?php
require 'config/database.php';
$conn = db_connect();
if ($conn === false) {
    echo 'DB_CONNECTION_FAILED';
} else {
    echo 'DB_CONNECTION_OK';
    $conn->close();
}
