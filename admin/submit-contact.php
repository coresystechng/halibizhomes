<?php

declare(strict_types=1);

require __DIR__ . '/db-connect.php';
require __DIR__ . '/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

function contact_field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function contact_respond(string $source, bool $success): void
{
    $page = $source === 'contact' ? '../contact.html' : '../index.html';
    header('Location: ' . $page . ($success ? '?success=1' : '?error=1'));
    exit;
}

$source = contact_field('source');
if ($source === 'flexown') {
    // Forward cached versions of the previous Flexown form to its own endpoint.
    header('Location: submit-joint-venture.php', true, 307);
    exit;
}
$source = in_array($source, ['index', 'contact'], true) ? $source : '';

$name = mb_substr(contact_field('name'), 0, 120);
$email = mb_substr(contact_field('email'), 0, 190);
$phone = mb_substr(contact_field('phone'), 0, 50);
$subject = mb_substr(contact_field('subject'), 0, 120);
$message = contact_field('message');

if ($name === '' || $phone === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    contact_respond($source, false);
}

$sourcePage = $source !== '' ? $source : null;
$subjectVal = $subject !== '' ? $subject : null;
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ipVal = $ip !== '' ? $ip : null;
$uaVal = $ua !== '' ? $ua : null;

try {
    $stmt = admin_db_prepare('INSERT INTO contact_inquiries (source_page, name, email, phone, subject, message, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    $stmt->bind_param('ssssssss', $sourcePage, $name, $email, $phone, $subjectVal, $message, $ipVal, $uaVal);
    if (!$stmt->execute()) {
        throw new RuntimeException('Database insert failed.');
    }
    $id = (int)$stmt->insert_id;
    $stmt->close();
} catch (Throwable $error) {
    error_log('Contact inquiry save failed (' . (int)$error->getCode() . ')');
    contact_respond($source, false);
}

$mailSubject = 'New Inquiry: ' . ($subject !== '' ? $subject : 'Contact Form');
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($mailSubject, ENT_QUOTES, 'UTF-8') . '</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 0; padding: 20px; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 0 auto; background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; margin-bottom: 20px; border-bottom: 2px solid #45a049; padding-bottom: 10px; }
        .field { margin-bottom: 15px; }
        .field strong { color: #555; display: inline-block; min-width: 80px; }
        .field span { color: #000; }
        .login-btn { display: inline-block; margin-top: 30px; padding: 12px 24px; background-color: #45a049; color: #fff; text-decoration: none; border-radius: 5px; font-weight: bold; }
        .login-btn:hover { background-color: #087708; }
    </style>
</head>
<body>
    <div class="container">
        <h2>New Inquiry</h2>
        <div class="field"><strong>Name:</strong> <span>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</span></div>
        <div class="field"><strong>Email:</strong> <span>' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</span></div>
        <div class="field"><strong>Subject:</strong> <span>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</span></div>
        <hr>
        <a href="https://halibizhomes.com/admin/messages.php" class="login-btn">View in Admin Dashboard</a>
    </div>
</body>
</html>
';
try {
    admin_send_mail($mailSubject, $html);
} catch (Throwable $error) {
    error_log('Contact inquiry notification failed for inquiry ' . $id);
}

contact_respond($source, true);
