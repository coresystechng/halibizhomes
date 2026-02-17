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

$pdo = admin_pdo();
$stmt = $pdo->prepare('INSERT INTO realtor_applications (name, email, phone, address, about, ip_address, user_agent, created_at) VALUES (:name, :email, :phone, :address, :about, :ip_address, :user_agent, NOW())');
$stmt->execute([
    ':name' => $name,
    ':email' => $email,
    ':phone' => $phone,
    ':address' => $address,
    ':about' => $about,
    ':ip_address' => $ip !== '' ? $ip : null,
    ':user_agent' => $ua !== '' ? $ua : null,
]);

$mailSubject = 'New Realtor Application';
$html = '<h2>New Realtor Application</h2>'
    . '<p><strong>Name:</strong> ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Email:</strong> ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Phone:</strong> ' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Address:</strong> ' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>About:</strong><br>' . nl2br(htmlspecialchars($about, ENT_QUOTES, 'UTF-8')) . '</p>';

admin_send_mail($mailSubject, $html);

header('Location: ../investment.html?success=1');
exit;
