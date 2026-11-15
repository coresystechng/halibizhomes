<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/flexown-data.php';

admin_require_login();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Cache-Control: no-store');

function flexown_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Flexown Eligibility | Halibiz Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link rel="icon" href="../assets/images/logo/logo_cropped.ico">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <h1 class="h2 mb-0">Flexown Eligibility</h1>
      <div class="d-flex flex-wrap gap-2">
        <?php if ($entry !== null): ?>
          <a class="btn btn-sm btn-outline-secondary" href="flexown-eligibility.php">Back to queue</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-outline-secondary" href="index.php">Dashboard</a>
      </div>
    </div>

    <?php if ($alert !== ''): ?>
      <p class="alert alert-warning" role="alert"><?= flexown_escape($alert) ?></p>
    <?php endif; ?>

    <?php if ($ready && $entry !== null): ?>
      <?php if ($notice !== null): ?>
        <p class="alert alert-<?= flexown_escape($notice[0]) ?>" role="status"><?= flexown_escape($notice[1]) ?></p>
      <?php endif; ?>
      <div class="row g-3 mb-4">
        <section class="col-lg-7" aria-labelledby="submission-title">
          <div class="card shadow-sm">
            <div class="card-body">
              <h2 id="submission-title" class="h5"><?= flexown_escape($entry['reference']) ?></h2>
              <p class="text-muted">Submitted <?= flexown_escape($entry['created_at']) ?></p>
              <dl class="row mb-0">
                <?php foreach (FLEXOWN_FIELDS as $field => $definition): ?>
                  <?php $value = $entry[$field]; ?>
                  <dt class="col-sm-6"><?= flexown_escape($definition['label']) ?></dt>
                  <dd class="col-sm-6 text-break"><?= flexown_escape($value === null ? '—' : ($definition['options'][$value] ?? $value)) ?></dd>
                <?php endforeach; ?>
              </dl>
            </div>
          </div>
        </section>
        <section class="col-lg-5" aria-labelledby="review-title">
          <div class="card shadow-sm">
            <div class="card-body">
              <h2 id="review-title" class="h5">Eligibility review</h2>
              <p>Current status <strong><?= flexown_escape(FLEXOWN_STATUSES[$entry['status']]) ?></strong></p>
              <form method="post" action="flexown-eligibility.php">
                <input type="hidden" name="csrf_token" value="<?= flexown_escape(admin_csrf_token()) ?>">
                <input type="hidden" name="reference" value="<?= flexown_escape($entry['reference']) ?>">
                <input type="hidden" name="previous_status" value="<?= flexown_escape($entry['status']) ?>">
                <input type="hidden" name="version" value="<?= flexown_escape($entry['review_version']) ?>">
                <label class="form-label" for="review-status">Review status</label>
                <select class="form-select mb-3" id="review-status" name="status" required>
                  <?php foreach (FLEXOWN_STATUSES as $status => $label): ?>
                    <option value="<?= flexown_escape($status) ?>" <?= $entry['status'] === $status ? 'selected' : '' ?>>
                      <?= flexown_escape($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit">Save status</button>
              </form>
            </div>
          </div>
        </section>
      </div>

      <section aria-labelledby="history-title">
        <h2 id="history-title" class="h5">Review history</h2>
        <?php if ($history === []): ?>
          <p>No status changes recorded.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped align-middle">
              <thead><tr><th scope="col">Date and time</th><th scope="col">Staff member</th><th scope="col">From</th><th scope="col">To</th></tr></thead>
              <tbody>
                <?php foreach ($history as $review): ?>
                  <tr>
                    <td><?= flexown_escape($review['created_at']) ?></td>
                    <td><?= flexown_escape($review['reviewer_username']) ?></td>
                    <td><?= flexown_escape(FLEXOWN_STATUSES[$review['previous_status']]) ?></td>
                    <td><?= flexown_escape(FLEXOWN_STATUSES[$review['status']]) ?></td>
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
                <input type="text" class="form-control" id="lookup-reference" name="reference" value="<?= flexown_escape($reference) ?>" maxlength="15" placeholder="FX-…" required>
                <button type="submit" class="btn btn-primary">Find</button>
              </div>
            </form>
            <form class="col-md-6" method="get" action="flexown-eligibility.php">
              <label class="form-label" for="status-filter">Filter by status</label>
              <div class="input-group">
                <select class="form-select" id="status-filter" name="status">
                  <option value="">All statuses</option>
                  <?php foreach (FLEXOWN_STATUSES as $status => $label): ?>
                    <option value="<?= flexown_escape($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                      <?= flexown_escape($label) ?>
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
            <thead><tr><th scope="col">Reference</th><th scope="col">Applicant</th><th scope="col">Property type</th><th scope="col">Status</th><th scope="col">Submitted</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <th scope="row"><a href="?reference=<?= rawurlencode($row['reference']) ?>"><?= flexown_escape($row['reference']) ?></a></th>
                  <td class="text-break"><?= flexown_escape($row['full_name']) ?></td>
                  <td><?= flexown_escape(FLEXOWN_FIELDS['property_type']['options'][$row['property_type']] ?? $row['property_type']) ?></td>
                  <td><?= flexown_escape(FLEXOWN_STATUSES[$row['status']]) ?></td>
                  <td><?= flexown_escape($row['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
      <?php if ($page > 1 || $hasNext): ?>
        <nav class="d-flex gap-2 align-items-center" aria-label="Eligibility queue pages">
          <?php if ($page > 1): ?>
            <a class="btn btn-sm btn-outline-secondary" href="?<?= flexown_escape(http_build_query(['status' => $statusFilter, 'page' => $page - 1])) ?>">Previous</a>
          <?php endif; ?>
          <span>Page <?= $page ?></span>
          <?php if ($hasNext): ?>
            <a class="btn btn-sm btn-outline-secondary" href="?<?= flexown_escape(http_build_query(['status' => $statusFilter, 'page' => $page + 1])) ?>">Next</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</body>
</html>
