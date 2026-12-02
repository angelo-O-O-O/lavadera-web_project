<?php
require_once __DIR__.'/../includes/auth.php'; client_require_customer();
$name=(string)($_SESSION['full_name']??'Customer');$canBook=true;$machines=[];
try{$machines=client_db()->query("SELECT machine_id,machine_name,machine_type,status,picture,cycle_started_at,cycle_finished_at,estimated_cycle_minutes,CASE WHEN machine_id=1 AND sensor_last_seen_at>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 45 SECOND) THEN 'Online' WHEN machine_id=1 THEN 'Offline' ELSE NULL END sensor_connection FROM washing_machines ORDER BY machine_id")->fetch_all(MYSQLI_ASSOC);}catch(Throwable $e){error_log('Machine page failed: '.$e->getMessage());}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#f4f8fb">
    <title>Customer dashboard | Lavadera</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/global.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/index.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/account.css') ?>">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"></noscript>
</head>
<body class="account-page customer-app home-page landing-page">
    <?php $activePage='machines'; include __DIR__.'/../includes/navbar.php'; ?>

    <main class="container account-shell customer-shell">
        <section class="account-welcome customer-welcome">
            <div>
                <p class="account-kicker home-eyebrow"><?= $canBook ? 'YOUR LAVADERA ACCOUNT' : 'CLIENT VIEW PREVIEW' ?></p>
                <h1>Welcome back, <?= esc($name) ?>.</h1>
                <p><?= $canBook ? 'Choose a machine to book a service. If it’s in use, request a preferred start time and your booking will remain pending until it’s available.' : 'Preview the machine status clients see. Sign in with a customer account to make bookings.' ?></p>
            </div>
            <?php if ($canBook): ?><a class="customer-welcome-link home-btn-primary" href="<?= site_url('account/orders') ?>">View order history <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a><?php endif ?>
        </section>

        <section class="customer-machine-section" id="machine-status" aria-labelledby="machines-title">
            <div class="customer-machine-section-heading">
                <div>
                    <p class="account-kicker home-eyebrow">SHOP STATUS</p>
                    <h2 id="machines-title">Choose a machine</h2>
                    <p>Machine availability refreshes every five seconds.</p>
                </div>
                <span id="customer-machine-update" class="customer-machine-updated"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Checking status…</span>
            </div>
            <div id="customer-machine-grid" class="customer-machine-grid" data-url="<?= site_url('api/machines') ?>" data-services="<?= site_url('api/services') ?>" data-book="<?= site_url('api/book') ?>" data-bootstrap="<?= base_url('assets/js/bootstrap.bundle.js') ?>" data-image-base="<?= base_url() ?>" aria-live="off">
                <?php if (!$machines): ?>
                    <p class="customer-machine-message">Machine statuses will appear here.</p>
                <?php else: ?>
                    <?php foreach ($machines as $machine):
                        $machineStatus = strtolower(trim((string)($machine['status'] ?? '')));
                        $machineStatusClass = match ($machineStatus) {
                            'available', 'idle', 'ready' => 'is-available',
                            'in use', 'in-use', 'occupied', 'running', 'busy' => 'is-in-use',
                            'maintenance' => 'is-maintenance',
                            'offline', 'error' => 'is-offline',
                            default => 'is-unknown',
                        };
                        $machineStatusLabel = match ($machineStatusClass) {
                            'is-available' => 'Available',
                            'is-in-use' => 'In use',
                            'is-maintenance' => 'Maintenance',
                            'is-offline' => 'Offline',
                            default => 'Status unknown',
                        };
                    ?>
                        <article class="customer-machine-item">
                            <img class="customer-machine-picture" src="<?= esc(base_url('img/machine.png')) ?>" alt="" loading="lazy">
                            <div class="customer-machine-details">
                                <strong><?= esc($machine['machine_name'] ?: 'Machine '.($machine['machine_id'] ?? '')) ?></strong>
                                <span class="customer-machine-type"><?= esc($machine['machine_type'] ?: 'Laundry machine') ?></span>
                                <span class="customer-machine-pill <?= esc($machineStatusClass) ?>"><i aria-hidden="true"></i><?= esc($machineStatusLabel) ?></span>
                                <?php if (!empty($machine['sensor_connection'])): ?>
                                    <span class="customer-machine-connection is-<?= esc(strtolower((string)$machine['sensor_connection'])) ?>">Sensor <?= esc($machine['sensor_connection']) ?></span>
                                <?php endif ?>
                                <?php if ($machineStatusClass === 'is-in-use'): ?>
                                    <span class="customer-machine-estimate">
                                        <?php if (!empty($machine['cycle_finished_at'])): ?>Cycle finished · staff confirmation pending
                                        <?php elseif (empty($machine['cycle_started_at']) || empty($machine['estimated_cycle_minutes'])): ?>Estimated availability: time not set
                                        <?php else: ?>Cycle in progress
                                        <?php endif ?>
                                    </span>
                                <?php endif ?>
                                <button class="customer-machine-book-btn" type="button" data-bs-toggle="modal" data-bs-target="#machineBookingModal" data-machine-id="<?= (int)$machine['machine_id'] ?>" data-machine-name="<?= esc($machine['machine_name'] ?? '') ?>" data-machine-status="<?= esc($machine['status'] ?? '') ?>" <?= $machineStatusClass !== 'is-available' ? 'disabled' : '' ?>><?= $machineStatusClass === 'is-available' ? 'Book this machine' : 'Unavailable' ?></button>
                            </div>
                        </article>
                    <?php endforeach ?>
                <?php endif ?>
            </div>
            <p id="customer-machine-message" class="customer-machine-footnote" role="status" aria-live="polite">Status is read from the shop database.</p>
        </section>

        <?php if ($canBook): ?><section class="customer-bottom-note">
            <span class="customer-bottom-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
            <p>Need to check a booking? <a href="<?= site_url('account/orders') ?>">Go to your order history</a>.</p>
        </section><?php endif ?>
    </main>

    <script type="application/json" id="initial-machine-data"><?= json_encode($machines, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
    <div class="modal fade customer-booking-modal" id="machineBookingModal" tabindex="-1" aria-labelledby="machineBookingTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <p class="account-kicker home-eyebrow mb-1">MACHINE BOOKING</p>
                        <h2 class="modal-title" id="machineBookingTitle">Book a service</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="booking-machine-summary">
                        <span class="booking-machine-icon"><i class="bi bi-gear" aria-hidden="true"></i></span>
                        <span><strong id="booking-machine-name">Choose a machine</strong><small id="booking-machine-state">Current status</small></span>
                    </div>
                    <form id="booking-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="machine_id" id="booking-machine-id">
                        <label for="service" class="form-label">Service</label>
                        <select class="form-select" name="service_id" id="service" required>
                            <option value="">Loading services…</option>
                        </select>
                        <label for="weight" class="form-label mt-3">Laundry weight</label>
                        <div class="input-group">
                            <input class="form-control" type="number" name="weight" id="weight" min="0.5" step="0.5" value="3" required>
                            <span class="input-group-text">kg</span>
                        </div>
                        <div id="schedule-field" class="schedule-field" hidden>
                            <label for="scheduled-at" class="form-label">Preferred start time <span class="text-danger">*</span></label>
                            <input class="form-control" type="datetime-local" name="scheduled_at" id="scheduled-at">
                            <small id="schedule-help">This machine is in use. Choose a time in the future. Your request will stay pending until the machine is available.</small>
                        </div>
                        <p id="booking-result" class="booking-result" role="status" aria-live="polite"></p>
                        <button class="btn account-book-button customer-book-button home-btn-primary w-100 mt-3" type="submit">Submit booking request <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </form>
                    <p class="booking-modal-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Your request and tracking number will appear in My orders.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= base_url('assets/js/bootstrap.bundle.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/machines.js') ?>" defer></script>
</body>
</html>
