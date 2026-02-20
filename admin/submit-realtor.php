<?php

declare(strict_types=1);

require __DIR__ . '/db-connect.php';
require __DIR__ . '/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$about = trim((string)($_POST['about'] ?? ''));

$name = mb_substr($name, 0, 120);
$email = mb_substr($email, 0, 190);
$phone = mb_substr($phone, 0, 50);
$address = mb_substr($address, 0, 255);
$about = mb_substr($about, 0, 1000);

if ($name === '' || $email === '' || $phone === '' || $address === '' || $about === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../investment.html?error=1');
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

$ipVal = $ip !== '' ? $ip : null;
$uaVal = $ua !== '' ? $ua : null;

$stmt = admin_db_prepare('INSERT INTO realtor_applications (name, email, phone, address, about, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
$stmt->bind_param('sssssss', $name, $email, $phone, $address, $about, $ipVal, $uaVal);
if (!$stmt->execute()) {
    throw new RuntimeException('Database insert failed.');
}
$stmt->close();

$mailSubject = 'New Realtor Application';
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
        <h2>New Realtor Application</h2>
        <div class="field"><strong>Name:</strong> <span>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</span></div>
        <div class="field"><strong>Email:</strong> <span>' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</span></div>
        <hr>
        <a href="https://halibizhomes.com/admin/realtors.php" class="login-btn">View in Admin Dashboard</a>
    </div>
</body>
</html>
';

admin_send_mail($mailSubject, $html);

header('Location: ../investment.html?success=1');
exit;
