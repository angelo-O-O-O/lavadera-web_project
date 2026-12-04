<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f8fb">
    <title><?= $mode === 'login' ? 'Sign in' : 'Create account' ?> | Lavadera</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/global.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/auth.css') ?>">
</head>
<body class="auth-page">
    <main class="container-fluid auth-page-shell">
        <div class="row g-0 auth-layout">
            <section class="col-lg-6 auth-brand-panel" aria-label="Lavadera">
                <a class="auth-brand-link" href="<?= site_url('/') ?>" aria-label="Lavadera home">
                    <img class="auth-brand-logo" src="<?= base_url('img/logo.jpg') ?>" alt="Lavadera Laundry Shop">
                </a>
                <div class="auth-brand-copy">
                    <span class="auth-eyebrow">A fresh start, every time</span>
                    <h1 class="auth-brand-title">Laundry day,<br><em>made lighter.</em></h1>
                    <p class="auth-brand-description">Fresh clothes and a little more time for the things you love.</p>
                </div>
                <p class="auth-brand-note"><span class="auth-brand-sparkle" aria-hidden="true">✦</span> Clean clothes. Clear mind.</p>
            </section>

            <section class="col-lg-6 auth-form-panel" aria-label="<?= $mode === 'login' ? 'Sign in' : 'Create account' ?>">
                <div class="auth-form-wrap">
                    <h2 class="auth-title"><?= $mode === 'login' ? 'Welcome back' : 'Create your account' ?></h2>
                    <p class="auth-description"><?= $mode === 'login' ? 'Sign in to manage your laundry, your way.' : 'Create an account to plan your laundry, your way.' ?></p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
                    <?php endif ?>

                    <form method="post" action="<?= site_url($mode) ?>">
                        <?= csrf_field() ?>
                        <?php if ($mode === 'signup'): ?>
                            <div class="mb-3">
                                <label class="form-label" for="full_name">Full name</label>
                                <input class="form-control" id="full_name" name="full_name" maxlength="150" pattern="[A-Za-zÀ-ÖØ-öø-ÿÑñ\s]+" autocomplete="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="phone">Phone</label>
                                <input class="form-control" id="phone" name="phone" maxlength="11" inputmode="numeric" pattern="09[0-9]{9}" autocomplete="tel">
                            </div>
                        <?php endif ?>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email address</label>
                            <input class="form-control" id="email" name="email" type="email" autocomplete="username" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <div class="password-field">
                                <input class="form-control" id="password" name="password" type="password" <?= $mode === 'signup' ? 'minlength="8"' : '' ?> autocomplete="<?= $mode === 'login' ? 'current-password' : 'new-password' ?>" required>
                                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">
                                    <svg class="password-icon" data-eye-open viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    <svg class="password-icon" data-eye-closed viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path d="m3 3 18 18"></path><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"></path><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"></path></svg>
                                </button>
                            </div>
                        </div>

                        <?php if ($mode === 'signup'): ?>
                            <div class="mb-3">
                                <label class="form-label" for="confirm_password">Confirm password</label>
                                <div class="password-field">
                                    <input class="form-control" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
                                    <button class="password-toggle" type="button" data-password-toggle aria-controls="confirm_password" aria-label="Show password" aria-pressed="false">
                                        <svg class="password-icon" data-eye-open viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <svg class="password-icon" data-eye-closed viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path d="m3 3 18 18"></path><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"></path><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"></path></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" id="terms" type="checkbox" name="terms" required>
                                <label class="form-check-label" for="terms">I agree to the terms and privacy policy</label>
                            </div>
                        <?php endif ?>

                        <button class="btn btn-primary d-block w-100 mt-3" type="submit">
                            <?= $mode === 'login' ? 'Sign in' : 'Create account' ?> <span aria-hidden="true">→</span>
                        </button>
                    </form>

                    <p class="mt-4 mb-0 text-center">
                        <?php if ($mode === 'login'): ?>
                            New to Lavadera? <a href="<?= site_url('signup') ?>">Create an account</a>
                        <?php else: ?>
                            Already have an account? <a href="<?= site_url('login') ?>">Sign in</a>
                        <?php endif ?>
                    </p>
                </div>
                <p class="auth-form-footer">Lavadera Laundry Shop · Clean &amp; fresh</p>
            </section>
        </div>
    </main>
    <script src="<?= base_url('assets/js/auth.js') ?>" defer></script>
</body>
</html>