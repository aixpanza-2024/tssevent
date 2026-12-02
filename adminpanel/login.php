<?php
require_once __DIR__ . '/auth.php';

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

if (tn_admin_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$user = '';
$lockSeconds = max(0, ($_SESSION['tn_lock_until'] ?? 0) - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = (string) ($_POST['password'] ?? '');

    if (!hash_equals(tn_admin_csrf(), (string) ($_POST['csrf'] ?? ''))) {
        $error = 'Your session expired. Please try again.';
    } elseif (!defined('TN_ADMIN_PASS_HASH') || password_get_info(TN_ADMIN_PASS_HASH)['algo'] === null || password_get_info(TN_ADMIN_PASS_HASH)['algo'] === 0) {
        // config.php on this server has no valid hash (placeholder left in, or hash broken by double quotes)
        $error = 'Admin password is not set up correctly in config.php on this server.';
    } elseif ($lockSeconds > 0) {
        $error = 'Too many failed attempts. Try again in ' . ceil($lockSeconds / 60) . ' minute(s).';
    } elseif (hash_equals(TN_ADMIN_USER, $user) && password_verify($pass, TN_ADMIN_PASS_HASH)) {
        session_regenerate_id(true);
        unset($_SESSION['tn_fails'], $_SESSION['tn_lock_until']);
        $_SESSION['tn_admin'] = $user;
        $_SESSION['tn_admin_seen'] = time();
        header('Location: index.php');
        exit;
    } else {
        usleep(400000); // slow down guessing
        $_SESSION['tn_fails'] = ($_SESSION['tn_fails'] ?? 0) + 1;
        if ($_SESSION['tn_fails'] >= 5) {
            $_SESSION['tn_lock_until'] = time() + 300;
            $_SESSION['tn_fails'] = 0;
            $error = 'Too many failed attempts. Try again in 5 minutes.';
        } else {
            $error = 'Incorrect username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login | TransNational</title>
    <link href="../assets/img/tn/favicon.png" rel="icon" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --tn-green: #107800; --tn-green-dark: #0b5a00; --tn-tint: #eef6ea; --tn-orange: #FF901F; --tn-ink: #17321c; }
        body { min-height: 100vh; margin: 0; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: linear-gradient(135deg, #f6f8f4 0%, var(--tn-tint) 100%); color: var(--tn-ink); font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
        .login-card { width: 100%; max-width: 400px; background: #fff; border: 1px solid #e1e9de; border-top: 4px solid var(--tn-orange); border-radius: 14px; padding: 34px 30px; box-shadow: 0 14px 40px rgba(23, 50, 28, .08); }
        .login-card img { width: 84px; height: 84px; display: block; margin: 0 auto 12px; }
        .login-card h1 { font-size: 22px; font-weight: 700; text-align: center; margin-bottom: 4px; }
        .login-card .sub { text-align: center; color: #66756a; font-size: 14px; margin-bottom: 24px; }
        .form-label { font-weight: 600; font-size: 14px; }
        .form-control:focus { border-color: var(--tn-green); box-shadow: 0 0 0 .2rem rgba(16, 120, 0, .15); }
        .input-group-text { background: var(--tn-tint); color: var(--tn-green-dark); border-color: #dee2e6; }
        .btn-tn { background: var(--tn-green); border-color: var(--tn-green); color: #fff; font-weight: 600; padding: 10px; }
        .btn-tn:hover { background: var(--tn-green-dark); border-color: var(--tn-green-dark); color: #fff; }
        .toggle-pw { border-color: #dee2e6; color: #66756a; }
    </style>
</head>
<body>
    <main class="login-card">
        <img src="../assets/img/tn/logo-240.png" alt="TransNational logo">
        <h1>Admin login</h1>
        <div class="sub">TransNational Global &middot; Registrations</div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?php echo e($error); ?></div>
        <?php elseif (isset($_GET['out'])): ?>
            <div class="alert alert-success py-2 small" role="status"><i class="bi bi-check-circle me-1"></i>You have been logged out.</div>
        <?php endif; ?>

        <form method="post" autocomplete="on" novalidate>
            <input type="hidden" name="csrf" value="<?php echo e(tn_admin_csrf()); ?>">
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input class="form-control" id="username" name="username" value="<?php echo e($user); ?>" autocomplete="username" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                    <button class="btn toggle-pw" type="button" aria-label="Show password" onclick="var p=document.getElementById('password');var s=p.type==='password';p.type=s?'text':'password';this.innerHTML=s?'<i class=&quot;bi bi-eye-slash&quot;></i>':'<i class=&quot;bi bi-eye&quot;></i>';"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button class="btn btn-tn w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i>Log in</button>
        </form>
    </main>
</body>
</html>
