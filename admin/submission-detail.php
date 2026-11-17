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
$listUrl = admin_submission_url($resource['list_page'], $query);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$record = $id ? admin_find_submission($submissionType, $id) : null;
if ($record === null) {
    http_response_code(404);
}
$isContact = $submissionType === 'contact';
if ($isContact && $record !== null && $record['source_page'] === 'flexown'
    && $record['subject'] === 'Flexown Joint Venture' && joint_venture_storage_ready()) {
    $reference = joint_venture_reference_for_contact((int)$record['id']);
    if ($reference !== null) {
        header('Location: ' . admin_submission_url('joint-venture-details.php', ['reference' => $reference]));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php admin_render_head($resource['detail_title']); ?>
<body class="bg-light">
  <?php admin_render_header($resource['list_page']); ?>
  <main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <h1 class="h2 mb-0"><?= admin_escape($resource['detail_title']) ?></h1>
      <a class="btn btn-outline-secondary" href="<?= admin_escape($listUrl) ?>"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Back to list</a>
    </div>

    <?php if ($record === null): ?>
      <p class="alert alert-warning" role="alert">This submission could not be found.</p>
    <?php else: ?>
      <?php if (($_GET['error'] ?? '') === 'delete_failed'): ?>
        <p class="alert alert-danger" role="alert">The submission could not be deleted. Please try again.</p>
      <?php endif; ?>
      <div class="row g-3 mb-4">
        <section class="col-lg-5" aria-labelledby="applicant-details">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <h2 class="h5 text-break" id="applicant-details"><?= admin_escape($record['name']) ?></h2>
              <p class="text-muted">Submitted <?php admin_render_date($record['created_at']); ?></p>
              <dl class="row mb-0">
                <dt class="col-sm-4">Email</dt>
                <dd class="col-sm-8"><?php admin_render_contact_value('email', $record['email']); ?></dd>
                <dt class="col-sm-4">Phone</dt>
                <dd class="col-sm-8"><?php admin_render_contact_value('phone', $record['phone']); ?></dd>
                <?php if ($isContact): ?>
                  <dt class="col-sm-4">Source</dt>
                  <?php $sources = ['contact' => 'Contact page', 'index' => 'Homepage', 'flexown' => 'Flexown joint venture']; ?>
                  <dd class="col-sm-8 text-break"><?= admin_escape($sources[$record['source_page']] ?? $record['source_page'] ?? '—') ?></dd>
                <?php else: ?>
                  <dt class="col-sm-4">Address</dt>
                  <dd class="col-sm-8 text-break" style="white-space: pre-wrap;"><?= admin_escape($record['address']) ?></dd>
                <?php endif; ?>
              </dl>
            </div>
          </div>
        </section>
        <section class="col-lg-7" aria-labelledby="submission-content">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <h2 class="h5" id="submission-content"><?= $isContact ? 'Message' : 'About the applicant' ?></h2>
              <?php if ($isContact && trim((string)$record['subject']) !== ''): ?>
                <p class="fw-semibold text-break"><?= admin_escape($record['subject']) ?></p>
              <?php endif; ?>
              <p class="mb-0 text-break" style="white-space: pre-wrap;"><?= admin_escape($record[$isContact ? 'message' : 'about']) ?></p>
            </div>
          </div>
        </section>
      </div>
      <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#delete-submission-modal">
        <i class="bi bi-trash me-2" aria-hidden="true"></i>Delete Submission
      </button>

      <div class="modal fade" id="delete-submission-modal" tabindex="-1" aria-labelledby="delete-submission-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h2 class="modal-title h5" id="delete-submission-title">Delete submission?</h2>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0 text-break">Permanently delete the submission from <strong><?= admin_escape($record['name']) ?></strong>?</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <form method="post" action="<?= admin_escape($resource['delete_page']) ?>">
                <input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
                <input type="hidden" name="q" value="<?= admin_escape($query['q']) ?>">
                <input type="hidden" name="page" value="<?= $query['page'] ?>">
                <input type="hidden" name="csrf_token" value="<?= admin_escape(admin_csrf_token()) ?>">
                <button class="btn btn-danger" type="submit">Delete</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
