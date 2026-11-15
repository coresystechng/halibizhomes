<?php

declare(strict_types=1);

require_once __DIR__ . '/flexown-data.php';
require_once __DIR__ . '/mail.php';

const FLEXOWN_FORM_LIFETIME = 7200;
const FLEXOWN_RATE_WINDOW = 900;
const FLEXOWN_RATE_LIMIT = 5;

function flexown_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
}

function flexown_notify_staff(string $reference): void
{
    $url = 'https://halibizhomes.com/admin/flexown-eligibility.php?reference=' . rawurlencode($reference);
    $subject = 'New Flexown eligibility submission ' . $reference;
    $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>New Flexown submission</title></head>'
        . '<body><p>Flexown eligibility reference <strong>' . htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') . '</strong></p>'
        . '<p><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Review in the Halibiz dashboard</a></p></body></html>';
    $text = "Flexown eligibility reference $reference\n\nReview in the Halibiz dashboard: $url";
    try {
        if (admin_send_mail($subject, $html, $text, 8)) {
            return;
        }
    } catch (Throwable $error) {
        // The eligibility record is already saved and visible in the queue.
    }
    error_log('Flexown staff notification failed for ' . $reference);
}

function flexown_send_applicant_receipt(string $email, string $reference): void
{
    $subject = 'Halibiz Flexown eligibility form received';
    $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>Flexown eligibility form received</title></head>'
        . '<body><p>We received your Halibiz Flexown eligibility form.</p>'
        . '<p>Your reference number is <strong>' . htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
        . '<p>The Halibiz team will review your details and contact you with the outcome.</p></body></html>';
    $text = "We received your Halibiz Flexown eligibility form.\n\nYour reference number is $reference."
        . "\n\nThe Halibiz team will review your details and contact you with the outcome.";

    try {
        if (admin_send_mail($subject, $html, $text, 8, $email)) {
            return;
        }
    } catch (Throwable $error) {
        // Receipt delivery is separate from the saved submission.
    }
    error_log('Flexown applicant receipt failed for ' . $reference);
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    flexown_response(405, ['message' => 'Request method not supported.']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    if (getenv('HALIBIZ_FLEXOWN_ENABLED') !== '1' || !flexown_storage_ready()) {
        if ($method === 'GET') {
            flexown_response(200, ['enabled' => false]);
        }
        flexown_response(503, ['message' => 'Online eligibility submissions are currently closed.']);
    }

    session_name('halibiz_flexown');
    if (!session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ])) {
        throw new RuntimeException('Could not start the form session.');
    }
    $now = time();
    $_SESSION['forms'] = array_filter(
        $_SESSION['forms'] ?? [],
        static fn(int $issued): bool => $issued > $now - FLEXOWN_FORM_LIFETIME
    );

    if ($method === 'GET') {
        $token = bin2hex(random_bytes(32));
        $_SESSION['forms'] = array_slice($_SESSION['forms'], -9, null, true);
        $_SESSION['forms'][$token] = $now;
        flexown_response(200, ['enabled' => true, 'token' => $token]);
    }

    $token = $_POST['submission_token'] ?? null;
    if (!is_string($token) || !isset($_SESSION['forms'][$token])) {
        flexown_response(409, ['message' => 'Your form session expired. Please try again.']);
    }
    $key = hash('sha256', $token);
    $existing = flexown_reference_for_submission($key);
    if ($existing !== null) {
        flexown_response(200, ['reference' => $existing]);
    }

    $trap = $_POST['website'] ?? '';
    if ($trap !== '' || $now - $_SESSION['forms'][$token] < 2) {
        flexown_response(429, ['message' => 'Please wait a moment before trying again.']);
    }

    $_SESSION['submissions'] = array_filter(
        $_SESSION['submissions'] ?? [],
        static fn(int $submitted): bool => $submitted > $now - FLEXOWN_RATE_WINDOW
    );
    if (count($_SESSION['submissions']) >= FLEXOWN_RATE_LIMIT) {
        header('Retry-After: ' . max(1, min($_SESSION['submissions']) + FLEXOWN_RATE_WINDOW - $now));
        flexown_response(429, ['message' => 'You have sent several forms recently. Please try again later.']);
    }

    [$fields, $errors] = flexown_validate_fields($_POST);
    if ($errors !== []) {
        flexown_response(422, ['message' => 'Check the highlighted fields and try again.', 'errors' => $errors]);
    }

    try {
        $reference = flexown_save_submission($key, $fields);
    } catch (mysqli_sql_exception $error) {
        if ((int)$error->getCode() === 1062 && ($existing = flexown_reference_for_submission($key)) !== null) {
            flexown_response(200, ['reference' => $existing]);
        }
        throw $error;
    }
    $_SESSION['submissions'][] = $now;
    session_write_close();

    flexown_notify_staff($reference);
    if ($fields['email'] !== null) {
        flexown_send_applicant_receipt($fields['email'], $reference);
    }
    flexown_response(201, ['reference' => $reference]);
} catch (Throwable $error) {
    error_log('Flexown submission service error (' . (int)$error->getCode() . ')');
    flexown_response(503, ['message' => 'We could not submit your form right now. Your entries will stay here so you can try again.']);
}
