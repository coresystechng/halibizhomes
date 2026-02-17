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
</head>
<body class="bg-light">
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h1 class="h4 mb-0">Contact Inquiries</h1>
        <div class="text-muted small">Showing latest <?php echo count($rows); ?> submissions</div>
      </div>
      <div class="d-flex gap-2">
        <a class="btn btn-sm btn-outline-secondary" href="index.php">Dashboard</a>
        <a class="btn btn-sm btn-outline-secondary" href="logout.php">Logout</a>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-striped table-hover mb-0 align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Created</th>
              <th>Source</th>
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
                <td class="text-nowrap"><?php echo htmlspecialchars((string)$r['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)($r['source_page'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)$r['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><a href="mailto:<?php echo htmlspecialchars((string)$r['email'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$r['email'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                <td><?php echo htmlspecialchars((string)$r['phone'], ENT_QUOTES, 'UTF-8'); ?></td>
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
