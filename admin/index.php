<?php
// Admin dashboard

declare(strict_types=1);

require __DIR__ . '/auth.php';
require __DIR__ . '/db-connect.php';

admin_require_login();

$pdo = admin_pdo();
$inquiriesCount = (int)$pdo->query('SELECT COUNT(*) AS c FROM contact_inquiries')->fetch()['c'];
$realtorsCount = (int)$pdo->query('SELECT COUNT(*) AS c FROM realtor_applications')->fetch()['c'];
$username = (string)($_SESSION['admin_username'] ?? 'admin');

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 mb-0">Dashboard</h1>
      <div class="d-flex align-items-center gap-2">
        <span class="text-muted small">Logged in as <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
        <a class="btn btn-sm btn-outline-secondary" href="logout.php">Logout</a>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-12 col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <h2 class="h6">Contact Inquiries</h2>
            <p class="mb-2"><strong><?php echo $inquiriesCount; ?></strong> total</p>
            <a class="btn btn-primary btn-sm" href="messages.php">View Inquiries</a>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <h2 class="h6">Realtor Applications</h2>
            <p class="mb-2"><strong><?php echo $realtorsCount; ?></strong> total</p>
            <a class="btn btn-primary btn-sm" href="realtors.php">View Applications</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
