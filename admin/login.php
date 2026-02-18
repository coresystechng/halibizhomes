<?php
// Admin login

declare(strict_types=1);

require __DIR__ . '/auth.php';
require __DIR__ . '/db-connect.php';

admin_session_start();

$error = '';

if (!empty($_SESSION['admin_user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Invalid username or password.';
        } else {
            $stmt = admin_db_prepare('SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            if (!$stmt->execute()) {
                throw new RuntimeException('Database query failed.');
            }
            $res = $stmt->get_result();
            $user = $res ? $res->fetch_assoc() : null;
            if ($res) {
                $res->free();
            }
            $stmt->close();

            if (!$user || !password_verify($password, (string)$user['password_hash'])) {
                $error = 'Invalid username or password.';
            } else {
                $_SESSION['admin_user_id'] = (int)$user['id'];
                $_SESSION['admin_username'] = (string)$user['username'];
                header('Location: index.php');
                exit;
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link rel="shortcut icon" href="../assets/images/logo/logo_cropped.ico" type="image/x-icon">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3 text-center">Admin Login</h1>
                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                        <form method="post" action="login.php" autocomplete="off">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>" />
                            <div class="mb-3">
                                <label class="form-label" for="username"><i class="bi bi-person-circle me-2"></i>Username</label>
                                <input class="form-control" type="text" name="username" id="username" required />
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password"><i class="bi bi-lock-fill me-2"></i>Password</label>
                                <input class="form-control" type="password" name="password" id="password" required />
                            </div>
                            <button class="btn btn-primary w-100" type="submit">Login <i class="bi bi-arrow-right ms-3"></i></button>
                        </form>
                        <p class="text-muted small mt-4 mb-0 text-center">Back to <a href="/" class="text-primary">Home</a>.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
