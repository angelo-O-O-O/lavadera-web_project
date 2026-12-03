<?php
require_once __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') { header('Location: app.php?page=dashboard'); exit; }
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_check_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    try {
        $stmt = admin_db()->prepare('SELECT user_id, full_name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($user && $user['role'] === 'admin' && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true); $_SESSION['user_id']=(int)$user['user_id']; $_SESSION['full_name']=$user['full_name']; $_SESSION['email']=$user['email']; $_SESSION['role']='admin';
            header('Location: app.php?page=dashboard'); exit;
        }
        $error = 'The email address or password is incorrect.';
    } catch (Throwable $e) { error_log('Admin sign-in failed: '.$e->getMessage()); $error='We could not sign you in right now. Please try again later.'; }
}
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#f4f8fb"><title>Admin sign in | Lavadera</title>
<link rel="stylesheet" href="<?= admin_e($base) ?>/assets/css/bootstrap.css"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"><link rel="stylesheet" href="<?= admin_e($base) ?>/assets/css/global.css"><link rel="stylesheet" href="<?= admin_e($base) ?>/assets/css/auth.css"><script src="<?= admin_e($base) ?>/assets/js/auth.js" defer></script></head>
<body class="auth-page"><main class="container-fluid auth-page-shell"><div class="row g-0 auth-layout"><aside class="col-12 col-md-5 auth-brand-panel" aria-label="Lavadera Laundry Shop"><a class="auth-brand-link" href="<?= admin_e(admin_client_home_url()) ?>"><img class="auth-brand-logo" src="<?= admin_e($base) ?>/img/logo.jpg" alt="Lavadera Laundry Shop"></a><div class="auth-brand-copy"><span class="auth-eyebrow">A fresh start, every time</span><h1 class="auth-brand-title">Laundry day,<br><em>made lighter.</em></h1><p class="auth-brand-description">Manage the shop, keep every order moving.</p></div><div class="auth-brand-note"><span class="auth-brand-sparkle">✦</span><span>Clean clothes. Clear mind.</span></div></aside><section class="col-12 col-md-7 auth-form-panel"><div class="auth-form-wrap"><header class="form-heading mb-4"><h2 class="h2 auth-title mb-2">Welcome back</h2><p class="auth-description mb-0">Sign in to the Lavadera admin workspace.</p></header>
<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= admin_e($error) ?></div><?php endif ?><form method="post" action="login.php"><?= admin_csrf() ?><div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" autocomplete="username" value="<?= admin_e($email) ?>" required></div><div class="mb-3"><label class="form-label" for="password">Password</label><div class="password-field"><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye password-icon" aria-hidden="true"></i></button></div></div><button class="btn btn-primary w-100" type="submit">Sign in <span aria-hidden="true">→</span></button></form></div><p class="auth-form-footer">Lavadera Laundry Shop <span>·</span> Admin</p></section></div></main></body></html>
