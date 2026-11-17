<?php

declare(strict_types=1);

require_once __DIR__ . '/joint-venture-data.php';
require_once __DIR__ . '/mail.php';

function joint_venture_respond(int $status, string $message, ?string $reference = null): void
{
    header('Cache-Control: no-store');
    $success = $status < 400;
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        $body = ['success' => $success, 'message' => $message];
        if ($reference !== null) {
            $body['reference'] = $reference;
        }
        echo json_encode($body);
    } else {
        $query = ['joint_venture' => $success ? 'success' : 'error'];
        if ($reference !== null) {
            $query['reference'] = $reference;
        }
        header('Location: ../flexown.html?' . http_build_query($query) . '#joint-venture', true, 303);
    }
    exit;
}

function joint_venture_notify_staff(string $reference): void
{
    $subject = 'New Flexown joint venture enquiry ' . $reference;
    $url = 'https://halibizhomes.com/admin/joint-venture-details.php?reference=' . rawurlencode($reference);
    $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>New joint venture enquiry</title></head><body>'
        . '<p>Joint venture reference <strong>' . htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') . '</strong></p>'
        . '<p><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Review the joint venture enquiry</a></p></body></html>';
    $text = "New Flexown joint venture enquiry $reference\n\nReview the enquiry: $url";
    try {
        if (admin_send_mail($subject, $html, $text, 8)) {
            return;
        }
    } catch (Throwable $error) {
        // The enquiry is available in the admin queue even if mail fails.
    }
    error_log('Joint venture notification failed for ' . $reference);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

if (($_POST['website'] ?? '') !== '') {
    joint_venture_respond(422, 'Please try submitting your enquiry again.');
}

$key = $_POST['submission_key'] ?? '';
if (!is_string($key) || ($key !== '' && !preg_match('/^[0-9a-f]{32}$/D', $key))) {
    joint_venture_respond(400, 'Refresh the page and try again.');
}
$submissionKey = $key === '' ? null : hash('sha256', $key);
$successMessage = 'Thanks for your interest in Flexown. The Halibiz team has received your joint venture enquiry.';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    if (!joint_venture_storage_ready()) {
        joint_venture_respond(503, 'Joint venture enquiries are temporarily unavailable. Please try again later.');
    }
    if ($submissionKey !== null && ($existing = joint_venture_reference_for_key($submissionKey)) !== null) {
        joint_venture_respond(200, $successMessage, $existing);
    }

    [$fields, $errors] = joint_venture_validate_fields($_POST);
    if ($errors !== []) {
        $field = array_key_first($errors);
        joint_venture_respond(422, JOINT_VENTURE_FIELDS[$field]['label'] . ': ' . $errors[$field]);
    }

    try {
        $reference = joint_venture_save($fields, $submissionKey);
    } catch (mysqli_sql_exception $error) {
        if ((int)$error->getCode() === 1062 && $submissionKey !== null
            && ($existing = joint_venture_reference_for_key($submissionKey)) !== null) {
            joint_venture_respond(200, $successMessage, $existing);
        }
        throw $error;
    }

    joint_venture_notify_staff($reference);
    joint_venture_respond(201, $successMessage, $reference);
} catch (Throwable $error) {
    error_log('Joint venture submission failed (' . (int)$error->getCode() . ')');
    joint_venture_respond(503, 'We could not save your enquiry right now. Please try again.');
}
