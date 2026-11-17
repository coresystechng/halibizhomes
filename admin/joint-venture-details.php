<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-ui.php';
require_once __DIR__ . '/submission-data.php';

admin_require_login();
header('Cache-Control: no-store');

$query = admin_submission_query($_GET);
$listUrl = admin_submission_url('joint-ventures.php', $query);
$reference = $_GET['reference'] ?? '';
$reference = is_string($reference) ? strtoupper(trim($reference)) : '';
$ready = joint_venture_storage_ready();
$record = $ready && joint_venture_reference_valid($reference) ? joint_venture_find($reference) : null;
if (!$ready) {
    http_response_code(503);
} elseif ($record === null) {
    http_response_code(404);
}

$groups = [
    'Applicant Details' => ['name', 'company_name', 'email', 'phone'],
    'Property Details' => ['property_type', 'property_location'],
];
?>
<!DOCTYPE html>
<html lang="en">
<?php admin_render_head('Joint Venture Details'); ?>
<body class="bg-light flexown-detail-page">
  <?php admin_render_header('joint-ventures.php'); ?>
  <main class="container py-4">
    <img class="d-none d-print-block" src="../assets/images/logo/halibz_logo.PNG" width="85" alt="Halibiz">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 d-print-none">
      <h1 class="h2 mb-0">Joint Venture Details</h1>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= admin_escape($listUrl) ?>"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Back to list</a>
        <?php if ($record !== null): ?>
          <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer me-2" aria-hidden="true"></i>Print</button>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($record === null): ?>
      <p class="alert alert-warning" role="alert"><?= $ready ? 'This joint venture enquiry could not be found.' : 'Joint venture enquiries are temporarily unavailable.' ?></p>
    <?php else: ?>
      <div class="row flexown-record-layout">
        <section class="col-lg-8 flexown-record" aria-labelledby="joint-venture-reference">
          <div class="card shadow-sm">
            <div class="card-body">
              <h2 class="h4 text-primary text-break" id="joint-venture-reference"><?= admin_escape($record['reference']) ?></h2>
              <p class="text-muted small mb-0">
                <i class="bi bi-calendar-event me-1" aria-hidden="true"></i><span class="visually-hidden">Submitted </span><?php admin_render_date($record['created_at']); ?>
              </p>
              <?php foreach ($groups as $heading => $fields): ?>
                <section class="flexown-record-group border-top pt-3 mt-3">
                  <h3 class="small text-primary fw-semibold"><?= admin_escape($heading) ?></h3>
                  <dl class="row mb-0">
                    <?php foreach ($fields as $field): ?>
                      <dt class="col-sm-5"><?= admin_escape(JOINT_VENTURE_FIELDS[$field]['label']) ?></dt>
                      <dd class="col-sm-7 text-break">
                        <?php if ($field === 'email' || $field === 'phone'): ?>
                          <?php admin_render_contact_value($field, $record[$field]); ?>
                        <?php else: ?>
                          <?= admin_escape($record[$field] ?? '—') ?>
                        <?php endif; ?>
                      </dd>
                    <?php endforeach; ?>
                  </dl>
                </section>
              <?php endforeach; ?>
              <section class="border-top pt-3 mt-3">
                <h3 class="small text-primary fw-semibold">Additional Details</h3>
                <p class="mb-0 text-break" style="white-space: pre-wrap;"><?= admin_escape($record['message'] ?? '—') ?></p>
              </section>
            </div>
          </div>
        </section>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
