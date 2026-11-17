<?php

declare(strict_types=1);

require_once __DIR__ . '/db-connect.php';

const JOINT_VENTURE_FIELDS = [
    'name' => ['label' => 'Full name', 'limit' => 120, 'required' => true],
    'company_name' => ['label' => 'Company name', 'limit' => 190],
    'email' => ['label' => 'Email address', 'limit' => 190, 'required' => true],
    'phone' => ['label' => 'Phone number', 'limit' => 50, 'required' => true],
    'property_type' => [
        'label' => 'Property type',
        'limit' => 120,
        'required' => true,
        'options' => ['Apartments', 'Office', 'Shop', 'Other'],
    ],
    'property_location' => ['label' => 'Property location', 'limit' => 190, 'required' => true],
    'message' => ['label' => 'Additional details', 'limit' => 3000],
];

const JOINT_VENTURES_PER_PAGE = 25;

function joint_venture_storage_ready(): bool
{
    static $ready;
    if ($ready !== null) {
        return $ready;
    }

    $db = admin_db();
    try {
        $result = $db->query('SELECT id FROM joint_ventures LIMIT 0');
        if ($result === false) {
            if ($db->errno === 1146) {
                return $ready = false;
            }
            throw new RuntimeException('Joint venture storage check failed.', $db->errno);
        }
        $result->free();
        return $ready = true;
    } catch (mysqli_sql_exception $error) {
        if ((int)$error->getCode() === 1146) {
            return $ready = false;
        }
        throw $error;
    }
}

function joint_venture_reference_valid(string $reference): bool
{
    return preg_match('/^JV-(?:[0-9A-F]{12}|L[0-9A-F]{8})$/D', $reference) === 1;
}

function joint_venture_validate_fields(array $input): array
{
    $fields = [];
    $errors = [];

    foreach (JOINT_VENTURE_FIELDS as $name => $rule) {
        $raw = $input[$name] ?? '';
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            $errors[$name] = 'Enter a valid value.';
            continue;
        }
        $value = trim($raw);
        $value = $name === 'message'
            ? str_replace(["\r\n", "\r"], "\n", $value)
            : preg_replace('/[\r\n]+/', ' ', $value);
        if ($value === '') {
            if (!empty($rule['required'])) {
                $errors[$name] = 'This field is required.';
            }
            $fields[$name] = null;
            continue;
        }
        if (mb_strlen($value, 'UTF-8') > $rule['limit']) {
            $errors[$name] = 'Use ' . $rule['limit'] . ' characters or fewer.';
            continue;
        }
        if (isset($rule['options']) && !in_array($value, $rule['options'], true)) {
            $errors[$name] = 'Select a property type from the list.';
            continue;
        }
        $fields[$name] = $value;
    }

    if (isset($fields['email']) && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    return [$fields, $errors];
}

function joint_venture_save(array $fields, ?string $submissionKey): string
{
    $reference = 'JV-' . strtoupper(bin2hex(random_bytes(6)));
    $stmt = admin_db_prepare(
        'INSERT INTO joint_ventures (reference, submission_key, name, company_name, email, phone, property_type, property_location, message)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    try {
        $stmt->bind_param(
            'sssssssss',
            $reference, $submissionKey, $fields['name'], $fields['company_name'], $fields['email'],
            $fields['phone'], $fields['property_type'], $fields['property_location'], $fields['message']
        );
        if (!$stmt->execute()) {
            throw new RuntimeException('Could not save joint venture.', $stmt->errno);
        }
    } finally {
        $stmt->close();
    }

    return $reference;
}

function joint_venture_reference_for_key(string $key): ?string
{
    $stmt = admin_db_prepare('SELECT reference FROM joint_ventures WHERE submission_key = ?');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row['reference'] ?? null;
}

function joint_venture_reference_for_contact(int $contactId): ?string
{
    $stmt = admin_db_prepare('SELECT reference FROM joint_ventures WHERE legacy_contact_id = ?');
    $stmt->bind_param('i', $contactId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row['reference'] ?? null;
}

function joint_venture_find(string $reference): ?array
{
    $stmt = admin_db_prepare(
        'SELECT reference, name, company_name, email, phone, property_type, property_location, message, created_at
         FROM joint_ventures WHERE reference = ?'
    );
    $stmt->bind_param('s', $reference);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $record;
}

function joint_venture_list(string $search, int $page): array
{
    $where = $search === '' ? '' : " WHERE reference LIKE ? ESCAPE '!' OR name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'";
    $match = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

    $count = admin_db_prepare('SELECT COUNT(*) FROM joint_ventures' . $where);
    if ($search !== '') {
        $count->bind_param('sss', $match, $match, $match);
    }
    $count->execute();
    $total = (int)$count->get_result()->fetch_row()[0];
    $count->close();
    $lastPage = max(1, (int)ceil($total / JOINT_VENTURES_PER_PAGE));
    $page = min($page, $lastPage);

    $limit = JOINT_VENTURES_PER_PAGE;
    $offset = ($page - 1) * $limit;
    $stmt = admin_db_prepare(
        'SELECT reference, name, company_name, property_type, property_location, created_at FROM joint_ventures'
        . $where . ' ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?'
    );
    if ($search === '') {
        $stmt->bind_param('ii', $limit, $offset);
    } else {
        $stmt->bind_param('sssii', $match, $match, $match, $limit, $offset);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return [$rows, $page, $lastPage, $total];
}
