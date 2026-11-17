<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-ui.php';
require_once __DIR__ . '/flexown-data.php';
require_once __DIR__ . '/submission-data.php';

admin_require_login();
header('Cache-Control: no-store');

$contactFilter = admin_contact_listing_filter();
$contactCountSql = 'SELECT COUNT(*) FROM contact_inquiries';
$inquiriesCount = (int)admin_db_query_value($contactCountSql . ($contactFilter === '' ? '' : ' WHERE ' . $contactFilter));
$jointVentureCount = joint_venture_storage_ready()
    ? (int)admin_db_query_value('SELECT COUNT(*) FROM joint_ventures')
    : null;
$realtorsCount = (int)admin_db_query_value('SELECT COUNT(*) FROM realtor_applications');
$flexownCount = null;
try {
    if (flexown_storage_ready()) {
        $flexownCount = (int)admin_db_query_value(
            "SELECT COUNT(*) FROM flexown_eligibility WHERE status IN ('received', 'needs_follow_up')"
        );
    }
} catch (Throwable $error) {
    error_log('Flexown dashboard count unavailable (' . (int)$error->getCode() . ')');
}

$username = $_SESSION['admin_username'] ?? 'admin';
$cards = [
    ['Contact Inquiries', $inquiriesCount, 'total', 'messages.php', 'View Inquiries'],
    ['Realtor Applications', $realtorsCount, 'total', 'realtors.php', 'View Applications'],
    ['Flexown Eligibility', $flexownCount, 'awaiting review', 'flexown-eligibility.php', 'View Queue'],
    ['Joint Ventures', $jointVentureCount, 'total', 'joint-ventures.php', 'View Joint Ventures'],
];
?>
<!DOCTYPE html>
<html lang="en">
<?php admin_render_head('Dashboard'); ?>
<body class="bg-light">
  <?php admin_render_header('index.php'); ?>
  <main class="container py-4">
    <h1 class="h2 mb-2">Admin Dashboard</h1>
    <p class="text-muted mb-4">Welcome, <?= admin_escape($username) ?>.</p>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3">
      <?php foreach ($cards as [$title, $count, $label, $url, $action]): ?>
        <div class="col">
          <section class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column align-items-start">
              <h2 class="h5"><?= admin_escape($title) ?></h2>
              <?php if ($count !== null): ?>
                <p class="mb-3"><strong><?= $count ?></strong> <?= admin_escape($label) ?></p>
              <?php else: ?>
                <p class="mb-3 text-muted">Queue count unavailable.</p>
              <?php endif; ?>
              <a class="btn btn-primary btn-sm mt-auto" href="<?= admin_escape($url) ?>"><?= admin_escape($action) ?> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
            </div>
          </section>
        </div>
      <?php endforeach; ?>
    </div>
  </main>
</body>
</html>
