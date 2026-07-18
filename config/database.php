<?php

require_once __DIR__ . '/config.php';

define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'handmade_haven');
define('DB_USER', 'root');
define('DB_PASS', '');

function ensure_database_schema(mysqli $connection): void
{
    $schemaPath = dirname(__DIR__) . '/database/schema.sql';

    if (!is_file($schemaPath)) {
        return;
    }

    $schemaSql = file_get_contents($schemaPath);
    if ($schemaSql === false || trim($schemaSql) === '') {
        return;
    }

    if (!$connection->multi_query($schemaSql)) {
        error_log('Database schema initialization failed: ' . $connection->error);
        return;
    }

    do {
        if ($result = $connection->store_result()) {
            $result->free();
        }
    } while ($connection->more_results() && $connection->next_result());
}

function db_connect(): mysqli|false
{
    static $connection = null;

    if ($connection instanceof mysqli) {
        return $connection;
    }

    $connection = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

    if ($connection->connect_error) {
        if (str_contains($connection->connect_error, 'Unknown database') || str_contains($connection->connect_error, 'No database selected')) {
            $setupConnection = @new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
            if ($setupConnection instanceof mysqli && !$setupConnection->connect_error) {
                $setupConnection->query('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`');
                $setupConnection->close();

                $connection = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
                if (!($connection instanceof mysqli)) {
                    error_log('Database connection failed after creating the database.');
                    return false;
                }
            }
        }

        if ($connection->connect_error) {
            error_log('Database connection failed: ' . $connection->connect_error);
            return false;
        }
    }

    $connection->set_charset('utf8mb4');
    ensure_database_schema($connection);
    return $connection;
}

function db_error(mysqli $connection): string
{
    return $connection->error;
}
