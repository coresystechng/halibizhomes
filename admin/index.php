<?php
// Admin dashboard

declare(strict_types=1);

require __DIR__ . '/auth.php';
require __DIR__ . '/db-connect.php';

admin_require_login();

$inquiriesCount = (int)admin_db_query_value('SELECT COUNT(*) FROM contact_inquiries');
$realtorsCount = (int)admin_db_query_value('SELECT COUNT(*) FROM realtor_applications');
$username = (string)($_SESSION['admin_username'] ?? 'admin');

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link rel="shortcut icon" href="../assets/images/logo/logo_cropped.ico" type="image/x-icon">
</head>
<body class="bg-light">
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 py-2">
      <h1 class="h2 mb-0"><i class="bi bi-house-door-fill me-2"></i>Admin Dashboard</h1>
      <div class="">
        <a class="btn btn-sm btn-outline-danger" href="logout.php">Logout</a>
      </div>
    </div>

    <h1 class="h5 text-muted text-primary py-3"> Welcome, <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></h1>

    <div class="row g-3">
      <div class="col-12 col-md-6">
        <div class="card shadow-sm py-3">
          <div class="card-body">
            <h2 class="h6">Contact Inquiries</h2>
            <p class="mb-2"><strong><?php echo $inquiriesCount; ?></strong> total</p>
            <a class="btn btn-primary btn-sm" href="messages.php">View Inquiries <i class="bi bi-arrow-right ms-2"></i></a>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6">
        <div class="card shadow-sm py-3">
          <div class="card-body">
            <h2 class="h6">Realtor Applications</h2>
            <p class="mb-2"><strong><?php echo $realtorsCount; ?></strong> total</p>
            <a class="btn btn-primary btn-sm" href="realtors.php">View Applications <i class="bi bi-arrow-right ms-2"></i></a>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6">
        <div class="card shadow-sm py-3">
          <div class="card-body">
            <h2 class="h6">Flexown Eligibility</h2>
            <p class="mb-2">Review and track eligibility submissions.</p>
            <a class="btn btn-primary btn-sm" href="flexown-eligibility.php">View Queue <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
