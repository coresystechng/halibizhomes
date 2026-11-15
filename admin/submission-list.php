<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-ui.php';
require_once __DIR__ . '/submission-data.php';

admin_require_login();
header('Cache-Control: no-store');
if (!isset($submissionType, ADMIN_SUBMISSION_TYPES[$submissionType])) {
    http_response_code(404);
    exit;
}

$resource = ADMIN_SUBMISSION_TYPES[$submissionType];
$query = admin_submission_query($_GET);
[$rows, $page, $lastPage, $total] = admin_load_submissions($submissionType, $query);
$query['page'] = $page;

$success = ($_GET['deleted'] ?? '') === '1';
$error = ($_GET['error'] ?? '') === 'invalid' ? 'That submission could not be found.' : '';
?>
<!DOCTYPE html>
<html lang="en">
<?php admin_render_head($resource['list_title']); ?>
<body class="bg-light">
  <?php admin_render_header($resource['list_page']); ?>
  <main class="container py-4">
    <h1 class="h2 mb-3"><?= admin_escape($resource['list_title']) ?></h1>

    <?php if ($success): ?>
      <p class="alert alert-success" role="status">Submission deleted.</p>
    <?php elseif ($error !== ''): ?>
      <p class="alert alert-warning" role="alert"><?= admin_escape($error) ?></p>
    <?php endif; ?>

    <form class="row g-2 align-items-end mb-4" method="get" action="<?= admin_escape($resource['list_page']) ?>">
      <div class="col-12 col-sm-7 col-lg-5">
        <label for="submission-search" class="form-label">Search by name or email</label>
        <input type="search" class="form-control" id="submission-search" name="q" maxlength="190" value="<?= admin_escape($query['q']) ?>">
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-primary">Search</button>
      </div>
      <?php if ($query['q'] !== ''): ?>
        <div class="col-auto">
          <a href="<?= admin_escape($resource['list_page']) ?>" class="btn btn-outline-secondary">Clear search</a>
        </div>
      <?php endif; ?>
    </form>

    <?php if ($rows === []): ?>
      <div class="card shadow-sm">
        <p class="card-body mb-0"><?= $query['q'] === '' ? 'No submissions yet.' : 'No submissions match your search.' ?></p>
      </div>
    <?php else: ?>
      <p class="small text-muted mb-2">
        Showing <?= ($page - 1) * ADMIN_SUBMISSIONS_PER_PAGE + 1 ?>–<?= ($page - 1) * ADMIN_SUBMISSIONS_PER_PAGE + count($rows) ?> of <?= $total ?>
      </p>
      <div class="card shadow-sm">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0 align-middle">
            <thead>
              <tr>
                <th scope="col">Name</th>
                <th scope="col" class="d-none d-md-table-cell"><?= admin_escape($resource['summary_column']) ?></th>
                <th scope="col" class="d-none d-md-table-cell">Submitted</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <?php
                $summary = trim((string)$row['summary']);
                if ($submissionType === 'realtor' && mb_strlen($summary, 'UTF-8') > 120) {
                    $summary = rtrim(mb_substr($summary, 0, 120, 'UTF-8')) . '…';
                }
                $details = admin_submission_url($resource['detail_page'], ['id' => $row['id']] + $query);
                ?>
                <tr>
                  <th scope="row" class="text-break">
                    <?= admin_escape($row['name']) ?>
                    <div class="small fw-normal"><?php admin_render_contact_value('email', $row['email']); ?></div>
                    <div class="small fw-normal"><?php admin_render_contact_value('phone', $row['phone']); ?></div>
                    <div class="d-md-none small fw-normal mt-2">
                      <?php if ($summary !== ''): ?>
                        <div><?= admin_escape($summary) ?></div>
                      <?php endif; ?>
                      <div class="text-muted"><?php admin_render_date($row['created_at']); ?></div>
                    </div>
                  </th>
                  <td class="text-break d-none d-md-table-cell"><?= admin_escape($summary !== '' ? $summary : '—') ?></td>
                  <td class="d-none d-md-table-cell"><?php admin_render_date($row['created_at']); ?></td>
                  <td><a class="btn btn-sm btn-primary text-nowrap" href="<?= admin_escape($details) ?>" aria-label="View details for <?= admin_escape($row['name']) ?>">View Details</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if ($lastPage > 1): ?>
        <nav class="d-flex flex-wrap gap-2 align-items-center mt-3" aria-label="Submission pages">
          <?php if ($page > 1): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= admin_escape(admin_submission_url($resource['list_page'], ['q' => $query['q'], 'page' => $page - 1])) ?>">Previous</a>
          <?php endif; ?>
          <span>Page <?= $page ?> of <?= $lastPage ?></span>
          <?php if ($page < $lastPage): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= admin_escape(admin_submission_url($resource['list_page'], ['q' => $query['q'], 'page' => $page + 1])) ?>">Next</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</body>
</html>
