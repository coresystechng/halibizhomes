<?php

declare(strict_types=1);

require_once __DIR__ . '/joint-venture-data.php';

const ADMIN_SUBMISSION_TYPES = [
    'contact' => [
        'list_title' => 'Contact Inquiries',
        'detail_title' => 'Contact Inquiry',
        'list_page' => 'messages.php',
        'detail_page' => 'contact-details.php',
        'delete_page' => 'delete-contact.php',
        'table' => 'contact_inquiries',
        'summary_column' => 'Subject',
        'summary_sql' => 'subject',
        'detail_fields' => 'source_page, subject, message',
    ],
    'realtor' => [
        'list_title' => 'Realtor Applications',
        'detail_title' => 'Realtor Application',
        'list_page' => 'realtors.php',
        'detail_page' => 'realtor-details.php',
        'delete_page' => 'delete-realtor.php',
        'table' => 'realtor_applications',
        'summary_column' => 'About the applicant',
        'summary_sql' => 'LEFT(about, 121)',
        'detail_fields' => 'address, about',
    ],
];

const ADMIN_SUBMISSIONS_PER_PAGE = 25;

function admin_submission_query(array $input): array
{
    $search = $input['q'] ?? '';
    if (!is_string($search) || !mb_check_encoding($search, 'UTF-8')) {
        $search = '';
    }
    $search = mb_substr(trim($search), 0, 190, 'UTF-8');
    $page = filter_var($input['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return ['q' => $search, 'page' => $page ?: 1];
}

function admin_submission_url(string $file, array $query = []): string
{
    if (($query['q'] ?? null) === '') {
        unset($query['q']);
    }
    if (($query['page'] ?? null) === 1) {
        unset($query['page']);
    }
    return $file . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}

function admin_contact_listing_filter(): string
{
    return joint_venture_storage_ready()
        ? 'NOT EXISTS (SELECT 1 FROM joint_ventures WHERE legacy_contact_id = contact_inquiries.id)'
        : '';
}

function admin_load_submissions(string $type, array $query): array
{
    $resource = ADMIN_SUBMISSION_TYPES[$type];
    // The SQL identifiers are fixed by the admin route, and search values are bound.
    $table = $resource['table'];
    $summary = $resource['summary_sql'];
    $search = $query['q'];
    $filters = [];
    if ($search !== '') {
        $filters[] = "(name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
    }
    if ($type === 'contact' && ($jointVentureFilter = admin_contact_listing_filter()) !== '') {
        $filters[] = $jointVentureFilter;
    }
    $where = $filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters);
    $match = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

    $count = admin_db_prepare('SELECT COUNT(*) FROM ' . $table . $where);
    if ($search !== '') {
        $count->bind_param('ss', $match, $match);
    }
    $count->execute();
    $total = (int)$count->get_result()->fetch_row()[0];
    $count->close();
    $lastPage = max(1, (int)ceil($total / ADMIN_SUBMISSIONS_PER_PAGE));
    $page = min($query['page'], $lastPage);

    $limit = ADMIN_SUBMISSIONS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    $stmt = admin_db_prepare(
        "SELECT id, name, email, phone, created_at, $summary AS summary FROM $table$where ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?"
    );
    if ($search === '') {
        $stmt->bind_param('ii', $limit, $offset);
    } else {
        $stmt->bind_param('ssii', $match, $match, $limit, $offset);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return [$rows, $page, $lastPage, $total];
}

function admin_find_submission(string $type, int $id): ?array
{
    $resource = ADMIN_SUBMISSION_TYPES[$type];
    $stmt = admin_db_prepare(
        'SELECT id, name, email, phone, created_at, ' . $resource['detail_fields'] . ' FROM ' . $resource['table'] . ' WHERE id = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $record;
}

function admin_delete_submission(string $type, int $id): bool
{
    $stmt = admin_db_prepare('DELETE FROM ' . ADMIN_SUBMISSION_TYPES[$type]['table'] . ' WHERE id = ?');
    try {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    } finally {
        $stmt->close();
    }
}
