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

$pdo = admin_pdo();
$stmt = $pdo->prepare('INSERT INTO contact_inquiries (source_page, name, email, phone, subject, message, ip_address, user_agent, created_at) VALUES (:source_page, :name, :email, :phone, :subject, :message, :ip_address, :user_agent, NOW())');
$stmt->execute([
    ':source_page' => $source !== '' ? $source : null,
    ':name' => $name,
    ':email' => $email,
    ':phone' => $phone,
    ':subject' => $subject !== '' ? $subject : null,
    ':message' => $message,
    ':ip_address' => $ip !== '' ? $ip : null,
    ':user_agent' => $ua !== '' ? $ua : null,
]);

$mailSubject = 'New Inquiry: ' . ($subject !== '' ? $subject : 'Contact Form');
$html = '<h2>New Inquiry</h2>'
    . '<p><strong>Source:</strong> ' . htmlspecialchars($source !== '' ? $source : 'unknown', ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Name:</strong> ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Email:</strong> ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Phone:</strong> ' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Subject:</strong> ' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Message:</strong><br>' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . '</p>';

admin_send_mail($mailSubject, $html);

header('Location: ' . ($source === 'contact' ? '../contact.html' : '../index.html') . '?success=1');
exit;
