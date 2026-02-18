<?php
// Database connection

declare(strict_types=1);

function admin_db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    $config = require __DIR__ . '/config.php';
    $db = $config['db'] ?? [];

    $host = (string)($db['host'] ?? 'localhost');
    $name = (string)($db['name'] ?? 'halibizhomes');
    $user = (string)($db['user'] ?? 'root');
    $pass = (string)($db['pass'] ?? '');
    $charset = (string)($db['charset'] ?? 'utf8mb4');

    $conn = new mysqli($host, $user, $pass, $name);
    if ($conn->connect_errno) {
        throw new RuntimeException('Database connection failed: ' . $conn->connect_error);
    }

    if (!$conn->set_charset($charset)) {
        throw new RuntimeException('Failed to set database charset.');
    }

    return $conn;
}

function admin_db_prepare(string $sql): mysqli_stmt
{
    $stmt = admin_db()->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Database prepare failed.');
    }
    return $stmt;
}

function admin_db_query_value(string $sql): string
{
    $res = admin_db()->query($sql);
    if (!$res) {
        throw new RuntimeException('Database query failed.');
    }
    $row = $res->fetch_row();
    $res->free();
    return isset($row[0]) ? (string)$row[0] : '';
}

function admin_db_query_all(string $sql): array
{
    $res = admin_db()->query($sql);
    if (!$res) {
        throw new RuntimeException('Database query failed.');
    }
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $res->free();
    return $rows;
}
?>
