<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-ui.php';
require_once __DIR__ . '/submission-data.php';

admin_require_login();
header('Cache-Control: no-store');

$query = admin_submission_query($_GET);
$ready = joint_venture_storage_ready();
if ($ready) {
    [$rows, $page, $lastPage, $total] = joint_venture_list($query['q'], $query['page']);
    $query['page'] = $page;
} else {
    http_response_code(503);
}
?>
<!DOCTYPE html>
<html lang="en">
<?php admin_render_head('Joint Ventures'); ?>
<body class="bg-light">
  <?php admin_render_header('joint-ventures.php'); ?>
  <main class="container py-4">
    <h1 class="h2 mb-3">Joint Ventures</h1>

    <?php if (!$ready): ?>
      <p class="alert alert-warning" role="alert">The joint venture queue is temporarily unavailable.</p>
    <?php else: ?>
      <form class="row g-2 align-items-end mb-4" method="get" action="joint-ventures.php">
        <div class="col-12 col-sm-7 col-lg-5">
          <label for="joint-venture-search" class="form-label">Search by reference, name or email</label>
          <input type="search" class="form-control" id="joint-venture-search" name="q" maxlength="190" value="<?= admin_escape($query['q']) ?>">
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary">Search</button>
        </div>
        <?php if ($query['q'] !== ''): ?>
          <div class="col-auto">
            <a href="joint-ventures.php" class="btn btn-outline-secondary">Clear search</a>
          </div>
        <?php endif; ?>
      </form>

      <?php if ($rows === []): ?>
        <div class="card shadow-sm">
          <p class="card-body mb-0"><?= $query['q'] === '' ? 'No joint venture enquiries yet.' : 'No enquiries match your search.' ?></p>
        </div>
      <?php else: ?>
        <?php $offset = ($page - 1) * JOINT_VENTURES_PER_PAGE; ?>
        <p class="small text-muted mb-2">Showing <?= $offset + 1 ?>–<?= $offset + count($rows) ?> of <?= $total ?></p>
        <div class="card shadow-sm">
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0 align-middle">
              <thead>
                <tr>
                  <th scope="col">Reference<span class="d-md-none"> / Name</span></th>
                  <th scope="col" class="d-none d-md-table-cell">Applicant</th>
                  <th scope="col" class="d-none d-md-table-cell">Property</th>
                  <th scope="col">Submitted</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row): ?>
                  <?php $details = admin_submission_url('joint-venture-details.php', ['reference' => $row['reference']] + $query); ?>
                  <tr>
                    <th scope="row" class="text-break">
                      <a href="<?= admin_escape($details) ?>"><?= admin_escape($row['reference']) ?></a>
                      <span class="d-block d-md-none small fw-normal"><?= admin_escape($row['name']) ?></span>
                    </th>
                    <td class="d-none d-md-table-cell text-break">
                      <?= admin_escape($row['name']) ?>
                      <?php if ($row['company_name'] !== null): ?>
                        <div class="small text-muted"><?= admin_escape($row['company_name']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="d-none d-md-table-cell text-break">
                      <?= admin_escape($row['property_type'] ?? '—') ?>
                      <?php if ($row['property_location'] !== null): ?>
                        <div class="small text-muted"><?= admin_escape($row['property_location']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td><?php admin_render_date($row['created_at']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <?php if ($lastPage > 1): ?>
          <nav class="d-flex flex-wrap gap-2 align-items-center mt-3" aria-label="Joint venture pages">
            <?php if ($page > 1): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= admin_escape(admin_submission_url('joint-ventures.php', ['q' => $query['q'], 'page' => $page - 1])) ?>">Previous</a>
            <?php endif; ?>
            <span>Page <?= $page ?> of <?= $lastPage ?></span>
            <?php if ($page < $lastPage): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= admin_escape(admin_submission_url('joint-ventures.php', ['q' => $query['q'], 'page' => $page + 1])) ?>">Next</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</body>
</html>
