<?php
require_once __DIR__ . '/../includes/auth.php';
client_require_customer();

$activePage = 'profile';
$message = '';
$error = '';
$db = client_db();
$id = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    client_csrf_check();

    $name = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    $isValidEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && preg_match('/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/', $email) === 1;
    // Kung gusto mong @gmail.com lang talaga ang pwede, palitan ang nasa itaas nito:
    // $isValidEmail = preg_match('/^[a-z0-9._%+-]+@gmail\.com$/', $email) === 1;

    if ($name === '' || mb_strlen($name) > 150 || !preg_match("/^[\p{L}\s.'-]+$/u", $name)) {
        $error = 'Full name must contain letters only (numbers are not allowed).';
    } elseif (!$isValidEmail || mb_strlen($email) > 190) {
        $error = 'Enter a valid email address (e.g., name@gmail.com).';
    } elseif (strlen($phone) > 11) {
        $error = 'Phone number must be up to 11 digits.';
    } else {
        try {
            $s = $db->prepare('SELECT COUNT(*) n FROM users WHERE email = ? AND user_id <> ?');
            $s->bind_param('si', $email, $id);
            $s->execute();
            if ((int) $s->get_result()->fetch_assoc()['n'] > 0) {
                $error = 'That email address is already in use.';
            } else {
                $hash = null;
                if ($new !== '') {
                    $s = $db->prepare('SELECT password_hash FROM users WHERE user_id = ?');
                    $s->bind_param('i', $id);
                    $s->execute();
                    $u = $s->get_result()->fetch_assoc();
                    if (strlen($new) < 8 || $new !== $confirm || !$u || !password_verify($current, (string) $u['password_hash'])) {
                        $error = 'Password change failed. Check your current password, use at least 8 characters, and confirm the new password.';
                    } else {
                        $hash = password_hash($new, PASSWORD_DEFAULT);
                    }
                }

                if ($error === '') {
                    if ($hash) {
                        $s = $db->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, password_hash = ? WHERE user_id = ?');
                        $s->bind_param('ssssi', $name, $email, $phone, $hash, $id);
                    } else {
                        $s = $db->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?');
                        $s->bind_param('sssi', $name, $email, $phone, $id);
                    }
                    $s->execute();
                    $_SESSION['full_name'] = $name;
                    $_SESSION['email'] = $email;
                    $message = 'Your profile has been saved.';
                }
            }
        } catch (Throwable $e) {
            error_log('Profile save failed: ' . $e->getMessage());
            $error = 'Your profile could not be saved. Please try again.';
        }
    }
}

$s = $db->prepare('SELECT full_name, email, phone FROM users WHERE user_id = ?');
$s->bind_param('i', $id);
$s->execute();
$profile = $s->get_result()->fetch_assoc() ?: ['full_name' => '', 'email' => '', 'phone' => ''];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>My profile | Lavadera</title>
    <link rel="stylesheet" href="<?= client_e(base_url('assets/css/bootstrap.css')) ?>">
    <link rel="stylesheet" href="<?= client_e(base_url('assets/css/global.css')) ?>">
    <link rel="stylesheet" href="<?= client_e(base_url('assets/css/account.css')) ?>">
    <link rel="stylesheet" href="<?= client_e(base_url('assets/css/account-pages.css')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
</head>
<body class="account-page customer-app">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container account-utility-main">
        <header class="account-page-heading">
            <p class="account-kicker">ACCOUNT</p>
            <h1>My profile</h1>
            <p>Update your contact details and sign-in password.</p>
        </header>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= client_e($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= client_e($error) ?></div>
        <?php endif; ?>

        <section class="account-panel">
            <form method="post" id="profile-form">
                <?= csrf_field() ?>
                <label class="form-label">Full name
                    <input
                        class="form-control"
                        type="text"
                        id="profile-full-name"
                        name="full_name"
                        maxlength="150"
                        pattern="[\p{L}\s.'-]+"
                        title="Letters, spaces, periods, apostrophes, and hyphens only"
                        value="<?= client_e($profile['full_name']) ?>"
                        required
                    >
                </label>
                <label class="form-label mt-3">Email address
                    <input
                        class="form-control"
                        id="profile-email"
                        name="email"
                        type="email"
                        maxlength="190"
                        placeholder="name@gmail.com"
                        pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}"
                        title="Enter a valid email address (e.g., name@gmail.com)"
                        value="<?= client_e($profile['email']) ?>"
                        required
                    >
                </label>
                <label class="form-label mt-3">Phone number
                    <input class="form-control" name="phone" maxlength="11" value="<?= client_e($profile['phone'] ?? '') ?>">
                </label>
                <hr>
                <h2 class="h5">Change password</h2>
                <p class="text-body-secondary">Leave these fields blank to keep your current password.</p>
                <label class="form-label">Current password
                    <input class="form-control" type="password" name="current_password" autocomplete="current-password">
                </label>
                <label class="form-label mt-3">New password
                    <input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password">
                </label>
                <label class="form-label mt-3">Confirm new password
                    <input class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password">
                </label>
                <button class="btn btn-primary mt-4" type="submit">Save profile</button>
            </form>
        </section>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script>
        (function () {
            const fullNameInput = document.querySelector('#profile-full-name');
            const emailInput = document.querySelector('#profile-email');
            const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

            if (fullNameInput) {
                const sanitizeName = (val) => String(val || '').replace(/[^\p{L}\s.'-]/gu, '');
                fullNameInput.value = sanitizeName(fullNameInput.value);

                fullNameInput.addEventListener('input', () => {
                    const cleaned = sanitizeName(fullNameInput.value);
                    if (fullNameInput.value !== cleaned) {
                        fullNameInput.value = cleaned;
                    }
                });
            }

            if (emailInput) {
                const validateEmail = () => {
                    const cleaned = String(emailInput.value || '').replace(/\s+/g, '').toLowerCase();
                    if (emailInput.value !== cleaned) {
                        emailInput.value = cleaned;
                    }
                    if (cleaned && !emailRegex.test(cleaned)) {
                        emailInput.setCustomValidity('Enter a valid email address (e.g., name@gmail.com).');
                    } else {
                        emailInput.setCustomValidity('');
                    }
                };

                validateEmail();
                emailInput.addEventListener('input', validateEmail);
            }
        })();
    </script>
</body>
</html>