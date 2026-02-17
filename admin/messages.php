<?php
// View contact form submissions

declare(strict_types=1);

require __DIR__ . '/auth.php';
require __DIR__ . '/db-connect.php';

admin_require_login();

$pdo = admin_pdo();
$stmt = $pdo->query('SELECT id, source_page, name, email, phone, subject, message, created_at FROM contact_inquiries ORDER BY created_at DESC LIMIT 200');
$rows = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Inquiries</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link rel="shortcut icon" href="../assets/images/logo/logo_cropped.ico" type="image/x-icon">
</head>
<body class="bg-light">
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h1 class="h2 mb-0 text-primary"><i class="bi bi-info-circle me-2"></i>Contact Inquiries</h1>
      </div>
      <div class="d-flex gap-2">
        <a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-house me-1"></i> Dashboard</a>
        <a class="btn btn-sm btn-outline-danger" href="logout.php">Logout <i class="bi bi-box-arrow-right ms-1"></i></a>
      </div>
    </div>

    <div class="card shadow-sm mt-4">
      <div class="table-responsive">
        <table class="table table-striped table-hover mb-0 align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Subject</th>
              <th>Message</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?php echo (int)$r['id']; ?></td>
                <td><?php echo htmlspecialchars((string)$r['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><a href="mailto:<?php echo htmlspecialchars((string)$r['email'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$r['email'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                <td><a href="tel:<?php echo htmlspecialchars((string)$r['phone'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$r['phone'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                <td><?php echo htmlspecialchars((string)($r['subject'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td style="min-width: 280px; white-space: pre-wrap;"><?php echo htmlspecialchars((string)$r['message'], ENT_QUOTES, 'UTF-8'); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
