<?php

declare(strict_types=1);

require_once __DIR__ . '/db-connect.php';

const FLEXOWN_STATUSES = [
    'received' => 'Received',
    'needs_follow_up' => 'Pending',
    'approved' => 'Approved',
    'declined' => 'Declined',
];

const FLEXOWN_PROJECTS = [
    'XPLUG by Halibiz' => 'XPLUG by Halibiz',
    'Westminster Residence' => 'Westminster Residence',
    'Halibiz Mall' => 'Halibiz Mall',
    '25 Arusha Residences' => '25 Arusha Residences',
    '17R Apartment By Halibiz' => '17R Apartment By Halibiz',
    'XHUB By Halibiz' => 'XHUB By Halibiz',
    // Previously displayed choices still resolve for older submissions and open forms.
    'XSPACE By Halibiz' => 'Westminster Residence',
    'XBOX by Halibiz' => 'XBOX by Halibiz',
    'Halibiz XCLUSIVE VILLAS' => 'Halibiz XCLUSIVE VILLAS',
];

const FLEXOWN_FIELDS = [
    'full_name' => ['label' => 'Full name', 'limit' => 120, 'required' => true],
    'phone' => ['label' => 'Phone number', 'limit' => 30, 'required' => true],
    'email' => ['label' => 'Email address', 'limit' => 190],
    'applicant_type' => ['label' => 'Applicant type', 'options' => [
        'individual' => 'Individual', 'company' => 'Company', 'joint' => 'Joint applicants',
    ]],
    'company_name' => ['label' => 'Company name', 'limit' => 190],
    'property_type' => ['label' => 'Property type', 'required' => true, 'options' => [
        'office' => 'Office', 'shop' => 'Shop', 'apartment' => 'Apartment',
        'other_commercial' => 'Other commercial space',
    ]],
    'preferred_property' => ['label' => 'Preferred Project', 'options' => FLEXOWN_PROJECTS],
    'intended_use' => ['label' => 'Intended use', 'options' => [
        'owner_occupation' => 'Owner occupation', 'business' => 'Business use',
        'residential' => 'Residential use', 'short_stay' => 'Sublet or short stay (Airbnb)',
    ]],
    'preferred_handover_date' => ['label' => 'Preferred handover date', 'limit' => 10],
    'preferred_term_months' => ['label' => 'Preferred term', 'options' => [
        '6' => '6 months', '12' => '12 months', '24' => '24 months',
    ]],
    'preferred_payment_frequency' => ['label' => 'Preferred instalment frequency', 'options' => [
        'monthly' => 'Monthly', 'quarterly' => 'Quarterly',
    ]],
    'deposit_readiness' => ['label' => 'Deposit readiness', 'options' => [
        '15-percent' => 'Ready to pay the minimum 15%',
        '30-percent' => 'Ready to pay the minimum 30%',
        '40-percent' => 'Ready to pay the minimum 40%',
        'planning' => 'Still planning the deposit',
        'ready' => 'Ready to pay the minimum 40%',
    ]],
];

function flexown_storage_ready(): bool
{
    try {
        $stmt = admin_db_prepare(
            'SELECT e.id FROM flexown_eligibility e LEFT JOIN flexown_eligibility_reviews r ON r.eligibility_id = e.id LIMIT 0'
        );
        $stmt->close();
        return true;
    } catch (mysqli_sql_exception $error) {
        if ((int)$error->getCode() === 1146) {
            return false;
        }
        throw $error;
    }
}

function flexown_validate_fields(array $input): array
{
    $fields = [];
    $errors = [];

    foreach (FLEXOWN_FIELDS as $name => $rule) {
        $raw = $input[$name] ?? '';
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            $errors[$name] = 'Enter a valid value.';
            continue;
        }
        $value = trim($raw);
        if ($value === '') {
            if (!empty($rule['required'])) {
                $errors[$name] = 'This field is required.';
            }
            $fields[$name] = null;
            continue;
        }
        if (isset($rule['options']) && !array_key_exists($value, $rule['options'])) {
            $errors[$name] = 'Choose one of the available options.';
            continue;
        }
        if (isset($rule['limit']) && mb_strlen($value, 'UTF-8') > $rule['limit']) {
            $errors[$name] = 'Use ' . $rule['limit'] . ' characters or fewer.';
            continue;
        }
        $fields[$name] = $value;
    }

    $phone = $fields['phone'] ?? null;
    if ($phone !== null && (!preg_match('/^\+?[0-9 ().-]+$/D', $phone)
        || !preg_match('/^[0-9]{7,15}$/D', preg_replace('/[^0-9]/', '', $phone)))) {
        $errors['phone'] = 'Enter a phone number with 7 to 15 digits. Spaces and common phone punctuation are allowed.';
    }
    if (isset($fields['email']) && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (isset($fields['preferred_handover_date'])) {
        $date = $fields['preferred_handover_date'];
        if (!preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
            $errors['preferred_handover_date'] = 'Enter a valid handover date.';
        }
    }

    if (isset($fields['preferred_property'])) {
        $fields['preferred_property'] = FLEXOWN_PROJECTS[$fields['preferred_property']];
    }
    if (($input['acknowledgement'] ?? '') !== '1') {
        $errors['acknowledgement'] = 'Confirm the acknowledgement to submit your form.';
    }

    return [$fields, $errors];
}

function flexown_reference_for_submission(string $key): ?string
{
    $stmt = admin_db_prepare('SELECT reference FROM flexown_eligibility WHERE submission_key = ?');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row['reference'] ?? null;
}

function flexown_save_submission(string $key, array $fields): string
{
    $reference = 'FX-' . strtoupper(bin2hex(random_bytes(6)));
    // These column names come from the field definitions, never from submitted keys.
    $columns = implode(', ', array_keys(FLEXOWN_FIELDS));
    $values = [$reference, $key];
    foreach (array_keys(FLEXOWN_FIELDS) as $name) {
        $values[] = $fields[$name];
    }
    $placeholders = implode(', ', array_fill(0, count($values), '?'));
    $stmt = admin_db_prepare("INSERT INTO flexown_eligibility (reference, submission_key, $columns) VALUES ($placeholders)");
    try {
        $stmt->bind_param(str_repeat('s', count($values)), ...$values);
        $stmt->execute();
    } finally {
        $stmt->close();
    }

    return $reference;
}

function flexown_find_eligibility(string $reference): ?array
{
    $stmt = admin_db_prepare('SELECT * FROM flexown_eligibility WHERE reference = ?');
    $stmt->bind_param('s', $reference);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

function flexown_list_eligibility(string $status, int $offset): array
{
    $sql = 'SELECT reference, full_name, property_type, status, created_at FROM flexown_eligibility';
    $stmt = admin_db_prepare($sql . ($status === '' ? '' : ' WHERE status = ?') . ' ORDER BY id DESC LIMIT 51 OFFSET ?');
    if ($status === '') {
        $stmt->bind_param('i', $offset);
    } else {
        $stmt->bind_param('si', $status, $offset);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function flexown_review_history(int $eligibilityId): array
{
    $stmt = admin_db_prepare(
        'SELECT previous_status, status, reviewer_username, created_at FROM flexown_eligibility_reviews WHERE eligibility_id = ? ORDER BY id DESC'
    );
    $stmt->bind_param('i', $eligibilityId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function flexown_update_review(
    int $eligibilityId,
    string $previousStatus,
    string $status,
    int $version,
    int $reviewerId,
    string $reviewerUsername
): bool {
    $db = admin_db();
    $db->begin_transaction();
    try {
        $stmt = admin_db_prepare(
            'UPDATE flexown_eligibility SET status = ?, review_version = review_version + 1 WHERE id = ? AND status = ? AND review_version = ?'
        );
        $stmt->bind_param('sisi', $status, $eligibilityId, $previousStatus, $version);
        $stmt->execute();
        $updated = $stmt->affected_rows === 1;
        $stmt->close();
        if (!$updated) {
            $db->rollback();
            return false;
        }

        $stmt = admin_db_prepare(
            'INSERT INTO flexown_eligibility_reviews (eligibility_id, previous_status, status, reviewer_id, reviewer_username) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('issis', $eligibilityId, $previousStatus, $status, $reviewerId, $reviewerUsername);
        $stmt->execute();
        $stmt->close();
        $db->commit();
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}
