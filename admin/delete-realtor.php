<?php
// Delete a realtor application

declare(strict_types=1);

require __DIR__ . '/auth.php';
require __DIR__ . '/db-connect.php';

admin_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: realtors.php?error=invalid');
    exit;
}

$stmt = admin_db_prepare('DELETE FROM realtor_applications WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    header('Location: realtors.php?error=delete_failed');
    exit;
}
$stmt->close();

header('Location: realtors.php?deleted=1');
exit;
