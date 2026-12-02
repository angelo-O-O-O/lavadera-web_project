<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= admin_e(ucfirst($section)) ?> | Lavadera Admin</title>
    <link rel="stylesheet" href="<?= admin_base_url('assets/css/bootstrap.css') ?>">
    <link rel="stylesheet" href="<?= admin_base_url('assets/css/admin.css') ?>">
    <link rel="stylesheet" href="<?= admin_base_url('assets/css/admin-panel.css') ?>">
    <link rel="stylesheet" href="<?= admin_base_url('assets/css/admin-flat.css') ?>">
</head>
<body class="admin-page">
<header class="admin-topbar">
    <button class="mobile-menu-button" id="mobileMenuButton" type="button" aria-label="Open navigation" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
    <a class="topbar-brand" href="<?= admin_url('dashboard') ?>"><img class="brand-logo" src="<?= admin_base_url('img/logo.jpg') ?>" alt="Laundry Shop logo"><span class="brand-copy"><strong>Laundry Shop</strong><small>ADMIN PANEL</small></span></a>
    <div class="topbar-actions">
        <div class="admin-identity"><span class="identity-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg></span><span><?= admin_e($name) ?></span></div>
        <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" title="Switch color theme"><svg class="sun-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg><svg class="moon-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 15.3A8.4 8.4 0 0 1 8.7 3.8 8.7 8.7 0 1 0 20.2 15.3Z"/><path d="M16.5 3v4M14.5 5h4"/></svg></button>
        <a class="signout-button" href="<?= admin_url('logout') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg><span>Sign out</span></a>
    </div>
</header>
<div class="admin-wrapper">
    
