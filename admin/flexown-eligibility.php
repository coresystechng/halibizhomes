<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-ui.php';
require_once __DIR__ . '/flexown-data.php';

admin_require_login();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Cache-Control: no-store');

function flexown_render_status(string $status): void
{
    $colors = [
        'received' => 'secondary',
        'needs_follow_up' => 'warning',
        'approved' => 'success',
        'declined' => 'danger',
    ];
    echo '<span class="badge text-bg-' . ($colors[$status] ?? 'secondary') . '">'
        . admin_escape(FLEXOWN_STATUSES[$status] ?? $status) . '</span>';
}

function flexown_request_string(array $request, string $name): string
{
    return is_string($request[$name] ?? null) ? trim($request[$name]) : '';
}

function flexown_redirect_review(string $reference, string $notice): void
{
    header('Location: flexown-eligibility.php?' . http_build_query(['reference' => $reference, 'notice' => $notice]), true, 303);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
$isPost = $method === 'POST';
if ($isPost && !admin_csrf_validate(flexown_request_string($_POST, 'csrf_token'))) {
    http_response_code(403);
    exit('Your session could not be verified. Return to the queue and try again.');
}

$reference = strtoupper(flexown_request_string($isPost ? $_POST : $_GET, 'reference'));
$statusFilter = flexown_request_string($_GET, 'status');
if (!isset(FLEXOWN_STATUSES[$statusFilter])) {
    $statusFilter = '';
}
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]) ?: 1;
$entry = null;
$rows = [];
$history = [];
$alert = '';
$ready = false;

try {
    $ready = flexown_storage_ready();
    if (!$ready) {
        http_response_code(503);
        $alert = 'The Flexown queue will be available after the database migration is applied.';
    } elseif ($reference !== '') {
        if (preg_match('/^FX-[0-9A-F]{12}$/D', $reference)) {
            $entry = flexown_find_eligibility($reference);
        }
        if ($entry === null) {
            http_response_code(404);
            $alert = 'No Flexown submission matches that reference.';
        } elseif ($isPost) {
            $status = flexown_request_string($_POST, 'status');
            $previousStatus = flexown_request_string($_POST, 'previous_status');
            $version = filter_input(INPUT_POST, 'version', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if (!isset(FLEXOWN_STATUSES[$status], FLEXOWN_STATUSES[$previousStatus]) || !is_int($version)) {
                flexown_redirect_review($reference, 'invalid');
            }
            if ($version !== (int)$entry['review_version'] || $previousStatus !== $entry['status']) {
                flexown_redirect_review($reference, 'stale');
            }
            if ($status === $previousStatus) {
                flexown_redirect_review($reference, 'unchanged');
            }
            $updated = flexown_update_review(
                (int)$entry['id'],
                $previousStatus,
                $status,
                $version,
                (int)$_SESSION['admin_user_id'],
                (string)$_SESSION['admin_username']
            );
            flexown_redirect_review($reference, $updated ? 'updated' : 'stale');
        } else {
            $history = flexown_review_history((int)$entry['id']);
        }
    } elseif ($isPost) {
        http_response_code(400);
        $alert = 'Enter a valid Flexown reference.';
    }

    if ($ready && $entry === null) {
        $rows = flexown_list_eligibility($statusFilter, ($page - 1) * 50);
    }
} catch (Throwable $error) {
    error_log('Flexown admin queue error (' . (int)$error->getCode() . ')');
    http_response_code(503);
    $ready = false;
    $alert = 'The Flexown queue is temporarily unavailable. Please try again.';
}

$notices = [
    'updated' => ['success', 'Review status updated.'],
    'stale' => ['warning', 'Another review changed this submission. Check the current status before saving again.'],
    'invalid' => ['warning', 'Select a valid review status and try again.'],
    'unchanged' => ['info', 'This submission already has that status.'],
];
$notice = $notices[flexown_request_string($_GET, 'notice')] ?? null;
$hasNext = count($rows) > 50;
if ($hasNext) {
    array_pop($rows);
}

$showEntry = $ready && $entry !== null;
$fieldGroups = [
    'personal-information' => ['Personal Information', ['full_name', 'phone', 'email', 'applicant_type', 'company_name']],
    'property-details' => ['Property Details', ['property_type', 'preferred_property', 'intended_use', 'preferred_handover_date']],
    'payment-details' => ['Payment Details', ['preferred_term_months', 'preferred_payment_frequency', 'deposit_readiness']],
];
?>
<!DOCTYPE html>
<html lang="en">
<?php admin_render_head('Flexown Eligibility'); ?>
<body class="bg-light<?= $showEntry ? ' flexown-detail-page' : '' ?>">
  <?php admin_render_header("flexown-eligibility.php"); ?>
  <main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4<?= $showEntry ? ' d-print-none' : '' ?>">
      <h1 class="h2 my-2"><?= $showEntry ? 'Flexown Eligibility Details' : 'Eligibility Details' ?></h1>
      <?php if ($showEntry): ?>
        <div class="d-print-none d-flex flex-wrap gap-2">
          <a class="btn btn-outline-secondary" href="flexown-eligibility.php"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Back <span class="d-none d-md-inline">to queue</span></a>
          <button class="btn btn-outline-primary" type="button" onclick="window.print()"><i class="bi bi-printer me-2" aria-hidden="true"></i>Print</button>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($alert !== ''): ?>
      <p class="alert alert-warning" role="alert"><?= admin_escape($alert) ?></p>
    <?php endif; ?>

    <?php if ($showEntry): ?>
      <img src="../assets/images/logo/halibz_logo.PNG" alt="Halibiz" width="105" class="d-none d-print-block mb-4">
      <?php if ($notice !== null): ?>
        <p class="d-print-none alert alert-<?= admin_escape($notice[0]) ?>" role="status"><?= admin_escape($notice[1]) ?></p>
      <?php endif; ?>
      <div class="row g-3 mb-4 flexown-record-layout">
        <section class="col-lg-7 flexown-record" aria-labelledby="submission-title">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
                <h2 id="submission-title" class="h3 text-primary mb-0"><?= admin_escape($entry['reference']) ?></h2>
                <span class="small d-inline-flex align-items-center gap-2">
                  <i class="bi bi-clipboard-check" role="img" aria-label="Eligibility status"></i>
                  <?php flexown_render_status($entry['status']); ?>
                </span>
              </div>
              <p class="text-muted small"><i class="bi bi-calendar3 me-2" role="img" aria-label="Submission date"></i><?php admin_render_date($entry['created_at']); ?></p>
              <?php foreach ($fieldGroups as $id => [$heading, $fields]): ?>
                <section class="flexown-record-group border-top pt-3 mt-3" aria-labelledby="<?= admin_escape($id) ?>">
                  <h3 id="<?= admin_escape($id) ?>" class="small text-primary fw-semibold mb-3"><?= admin_escape($heading) ?></h3>
                  <dl class="row mb-0">
                    <?php foreach ($fields as $field): ?>
                      <?php
                      $definition = FLEXOWN_FIELDS[$field];
                      $value = $entry[$field];
                      ?>
                      <dt class="col-sm-6"><?= admin_escape($definition['label']) ?></dt>
                      <dd class="col-sm-6 text-break">
                        <?php if ($field === 'email' || $field === 'phone'): ?>
                          <?php admin_render_contact_value($field, $value); ?>
                        <?php elseif ($field === 'preferred_handover_date'): ?>
                          <?php admin_render_date($value); ?>
                        <?php else: ?>
                          <?= admin_escape($value === null ? '—' : ($definition['options'][$value] ?? $value)) ?>
                        <?php endif; ?>
                      </dd>
                    <?php endforeach; ?>
                  </dl>
                </section>
              <?php endforeach; ?>
            </div>
          </div>
        </section>
        <section class="col-lg-5 d-print-none" aria-labelledby="review-title">
          <div class="card shadow-sm">
            <div class="card-body">
              <h2 id="review-title" class="h5">Eligibility review</h2>
              <form method="post" action="flexown-eligibility.php">
                <input type="hidden" name="csrf_token" value="<?= admin_escape(admin_csrf_token()) ?>">
                <input type="hidden" name="reference" value="<?= admin_escape($entry['reference']) ?>">
                <input type="hidden" name="previous_status" value="<?= admin_escape($entry['status']) ?>">
                <input type="hidden" name="version" value="<?= admin_escape($entry['review_version']) ?>">
                <label class="form-label" for="review-status">Set current status</label>
                <select class="form-select mb-3" id="review-status" name="status" required>
                  <?php foreach (FLEXOWN_STATUSES as $status => $label): ?>
                    <option value="<?= admin_escape($status) ?>" <?= $entry['status'] === $status ? 'selected' : '' ?>>
                      <?= admin_escape($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit">Save status</button>
              </form>
            </div>
          </div>
        </section>
      </div>

      <section class="d-print-none" aria-labelledby="history-title">
        <h2 id="history-title" class="h5">Review history</h2>
        <?php if ($history === []): ?>
          <p>No status changes recorded.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped align-middle">
              <thead><tr><th scope="col">Date</th><th scope="col">Staff</th><th scope="col">From</th><th scope="col">To</th></tr></thead>
              <tbody>
                <?php foreach ($history as $review): ?>
                  <tr>
                    <td><?= admin_escape(date('d/m/Y H:i', strtotime((string) $review['created_at']))) ?></td>
                    <td><?= admin_escape($review['reviewer_username']) ?></td>
                    <td><?php flexown_render_status($review['previous_status']); ?></td>
                    <td><?php flexown_render_status($review['status']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php elseif ($ready): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="row g-3">
            <form class="col-md-6" method="get" action="flexown-eligibility.php">
              <label class="form-label" for="lookup-reference">Find by reference</label>
              <div class="input-group">
                <input type="text" class="form-control" id="lookup-reference" name="reference" value="<?= admin_escape($reference) ?>" maxlength="15" placeholder="FX-…" required>
                <button type="submit" class="btn btn-primary">Find</button>
              </div>
            </form>
            <form class="col-md-6" method="get" action="flexown-eligibility.php">
              <label class="form-label" for="status-filter">Filter by status</label>
              <div class="input-group">
                <select class="form-select" id="status-filter" name="status">
                  <option value="">All statuses</option>
                  <?php foreach (FLEXOWN_STATUSES as $status => $label): ?>
                    <option value="<?= admin_escape($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                      <?= admin_escape($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline-secondary">Filter</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <?php if ($rows === []): ?>
        <p>No submissions found.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead>
              <tr>
                <th scope="col">Reference<span class="d-md-none"> / Name</span></th>
                <th scope="col" class="d-none d-md-table-cell">Applicant</th>
                <th scope="col" class="d-none d-md-table-cell">Property type</th>
                <th scope="col">Status</th>
                <th scope="col" class="d-none d-md-table-cell">Submitted</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <th scope="row">
                    <a class="text-break" href="?reference=<?= rawurlencode($row['reference']) ?>"><?= admin_escape($row['reference']) ?></a>
                    <span class="d-block d-md-none small fw-normal text-break"><?= admin_escape($row['full_name']) ?></span>
                  </th>
                  <td class="d-none d-md-table-cell text-break"><?= admin_escape($row['full_name']) ?></td>
                  <td class="d-none d-md-table-cell"><?= admin_escape(FLEXOWN_FIELDS['property_type']['options'][$row['property_type']] ?? $row['property_type']) ?></td>
                  <td><?php flexown_render_status($row['status']); ?></td>
                  <td class="d-none d-md-table-cell"><?php admin_render_date($row['created_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
      <?php if ($page > 1 || $hasNext): ?>
        <nav class="d-flex gap-2 align-items-center" aria-label="Eligibility queue pages">
          <?php if ($page > 1): ?>
            <a class="btn btn-sm btn-outline-secondary" href="?<?= admin_escape(http_build_query(['status' => $statusFilter, 'page' => $page - 1])) ?>">Previous</a>
          <?php endif; ?>
          <span>Page <?= $page ?></span>
          <?php if ($hasNext): ?>
            <a class="btn btn-sm btn-outline-secondary" href="?<?= admin_escape(http_build_query(['status' => $statusFilter, 'page' => $page + 1])) ?>">Next</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</body>
</html>
