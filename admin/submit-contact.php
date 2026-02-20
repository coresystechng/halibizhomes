<?php

declare(strict_types=1);

require __DIR__ . '/db-connect.php';
require __DIR__ . '/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$source = isset($_POST['source']) ? trim((string)$_POST['source']) : '';
$source = in_array($source, ['index', 'contact'], true) ? $source : '';

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$subject = trim((string)($_POST['subject'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

$name = mb_substr($name, 0, 120);
$email = mb_substr($email, 0, 190);
$phone = mb_substr($phone, 0, 50);
$subject = mb_substr($subject, 0, 120);

if ($name === '' || $email === '' || $phone === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ' . ($source === 'contact' ? '../contact.html' : '../index.html') . '?error=1');
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

$sourcePage = $source !== '' ? $source : null;
$subjectVal = $subject !== '' ? $subject : null;
$ipVal = $ip !== '' ? $ip : null;
$uaVal = $ua !== '' ? $ua : null;

$stmt = admin_db_prepare('INSERT INTO contact_inquiries (source_page, name, email, phone, subject, message, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
$stmt->bind_param('ssssssss', $sourcePage, $name, $email, $phone, $subjectVal, $message, $ipVal, $uaVal);
if (!$stmt->execute()) {
    throw new RuntimeException('Database insert failed.');
}
$stmt->close();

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
admin_send_mail($mailSubject, $html);

header('Location: ' . ($source === 'contact' ? '../contact.html' : '../index.html') . '?success=1');
exit;
