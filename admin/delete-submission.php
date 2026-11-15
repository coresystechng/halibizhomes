<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/submission-data.php';

admin_require_login();
if (!isset($submissionType, ADMIN_SUBMISSION_TYPES[$submissionType])) {
    http_response_code(404);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || !admin_csrf_validate($token)) {
    http_response_code(403);
    exit('Your session could not be verified. Return to the submission and try again.');
}

$resource = ADMIN_SUBMISSION_TYPES[$submissionType];
$query = admin_submission_query($_POST);
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
try {
    $deleted = $id && admin_delete_submission($submissionType, $id);
    $redirect = admin_submission_url($resource['list_page'], $query + ($deleted ? ['deleted' => '1'] : ['error' => 'invalid']));
} catch (Throwable $error) {
    error_log('Admin submission deletion failed (' . (int)$error->getCode() . ')');
    $redirect = admin_submission_url($resource['detail_page'], ['id' => $id, 'error' => 'delete_failed'] + $query);
}

header('Location: ' . $redirect, true, 303);
exit;
