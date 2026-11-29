<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#f4f8fb">
    <title>My orders | Lavadera</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/global.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/index.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/account.css') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
</head>
<body class="account-page customer-app home-page landing-page">
    <header class="home-header landing-header account-topbar customer-topbar">
        <div class="navbar home-navbar container landing-navbar customer-navbar">
            <a class="home-brand landing-brand customer-brand" href="<?= site_url('account') ?>" aria-label="Lavadera dashboard">
                <img src="<?= base_url('img/logo.jpg') ?>" alt="" class="customer-brand-logo">
                <span>Lavadera<span class="customer-brand-period">.</span></span>
            </a>
            <nav class="landing-nav-center customer-nav-links" aria-label="Customer navigation">
                <a href="<?= site_url('account') ?>">Machines</a>
                <a href="<?= site_url('account') ?>#machine-status">Machine status</a>
                <a class="is-current" href="<?= site_url('account/orders') ?>">My orders</a>
            </nav>
            <div class="home-nav-actions landing-nav-actions customer-nav-actions">
                <a class="home-nav-cta customer-signout" href="<?= site_url('logout') ?>">Sign out <i class="bi bi-box-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </header>

    <main class="container account-shell customer-shell">
        <section class="account-welcome customer-welcome customer-welcome-compact">
            <div>
                <p class="account-kicker home-eyebrow">YOUR LAVADERA ACCOUNT</p>
                <h1>My orders</h1>
                <p>Review your laundry bookings, tracking numbers, and order status.</p>
            </div>
            <a class="customer-welcome-link home-btn-primary" href="<?= site_url('account') ?>#machine-status">Choose a machine <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </section>

        <?php if ($orders === []): ?>
            <section class="account-card customer-card home-service-card customer-empty-state text-center">
                <span class="customer-empty-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                <p class="account-kicker home-eyebrow">NO BOOKINGS YET</p>
                <h2>Your order history is empty.</h2>
                <p class="account-muted mt-2">Once you place a booking, its tracking number and status will appear here.</p>
                <a class="btn account-book-button customer-book-button home-btn-primary mt-2" href="<?= site_url('account') ?>#machine-status">Choose a machine <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </section>
        <?php else: ?>
            <div class="customer-orders-list">
                <?php foreach ($orders as $order): ?>
                    <?php $statusClass = match (strtolower((string) $order['order_status'])) {
                        'completed' => 'is-completed',
                        'cancelled' => 'is-cancelled',
                        'washing', 'processing' => 'is-processing',
                        default => 'is-pending',
                    }; ?>
                    <article class="account-card customer-card home-service-card customer-order-card">
                        <div class="customer-order-main">
                            <div class="customer-order-heading">
                                <div>
                                    <p class="account-kicker home-eyebrow">TRACKING NUMBER</p>
                                    <h2><?= esc($order['tracking_no']) ?></h2>
                                </div>
                                <span class="customer-order-status <?= esc($statusClass) ?>"><?= esc($order['order_status']) ?></span>
                            </div>
                            <div class="customer-order-details">
                                <span><i class="bi bi-basket2" aria-hidden="true"></i> <?= esc($order['service_name']) ?></span>
                                <span><i class="bi bi-speedometer2" aria-hidden="true"></i> <?= esc($order['weight_load']) ?> kg</span>
                                <?php if (!empty($order['machine_name'])): ?><span><i class="bi bi-gear" aria-hidden="true"></i> <?= esc($order['machine_name']) ?></span><?php endif ?>
                                <?php if (!empty($order['scheduled_at'])): ?><span><i class="bi bi-clock" aria-hidden="true"></i> Requested start <?= esc($order['scheduled_at']) ?></span><?php endif ?>
                                <span><i class="bi bi-calendar3" aria-hidden="true"></i> Booked <?= esc($order['created_at']) ?></span>
                            </div>
                        </div>
                        <div class="customer-order-total">
                            <span>Order total</span>
                            <strong>₱<?= number_format((float) $order['total_price'], 2) ?></strong>
                        </div>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </main>
</body>
</html>






