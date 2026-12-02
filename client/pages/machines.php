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
            <div id="customer-machine-grid" class="customer-machine-grid" data-url="<?= site_url('api/machines') ?>" data-image-base="<?= base_url() ?>" aria-live="off">
                <p class="customer-machine-message">Machine statuses will appear here.</p>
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

    <script>
        const machineGrid = document.querySelector('#customer-machine-grid');
        const customerCanBook = <?= $canBook ? 'true' : 'false' ?>;
        const serviceSelect = document.querySelector('#service');
        const bookingForm = document.querySelector('#booking-form');
        const bookingResult = document.querySelector('#booking-result');
        const scheduledField = document.querySelector('#schedule-field');
        const scheduledInput = document.querySelector('#scheduled-at');
        const scheduleHelp = document.querySelector('#schedule-help');
        const machineUpdate = document.querySelector('#customer-machine-update');
        const machineMessage = document.querySelector('#customer-machine-message');
        const bookingMachineId = document.querySelector('#booking-machine-id');
        const bookingMachineName = document.querySelector('#booking-machine-name');
        const bookingMachineState = document.querySelector('#booking-machine-state');
        let bookingModal = null;
        let bootstrapModalPromise = null;
        function ensureBootstrapModal() {
            if (window.bootstrap?.Modal) {
                bookingModal = window.bootstrap.Modal.getOrCreateInstance(document.querySelector('#machineBookingModal'));
                return Promise.resolve();
            }
            if (!bootstrapModalPromise) {
                bootstrapModalPromise = new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = api.bootstrap;
                    script.onload = () => {
                        if (!window.bootstrap?.Modal) return reject(new Error('Bootstrap modal unavailable'));
                        bookingModal = window.bootstrap.Modal.getOrCreateInstance(document.querySelector('#machineBookingModal'));
                        resolve();
                    };
                    script.onerror = reject;
                    document.body.append(script);
                });
            }
            return bootstrapModalPromise;
        }
        function sameOriginPath(url) {
            const parsed = new URL(url, window.location.href);
            return `${parsed.pathname}${parsed.search}`;
        }

        const api = {
            services: sameOriginPath(<?= json_encode(site_url('api/services')) ?>),
            machines: sameOriginPath(<?= json_encode(site_url('api/machines')) ?>),
            book: sameOriginPath(<?= json_encode(site_url('api/book')) ?>),
            bootstrap: sameOriginPath(<?= json_encode(base_url('assets/js/bootstrap.bundle.js')) ?>)
        };

        fetch(api.services, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(response => {
                if (!response.ok) throw new Error('Services could not be loaded. Please refresh the page.');
                return response.json();
            })
            .then(services => {
                serviceSelect.replaceChildren();
                if (!services.length) {
                    serviceSelect.add(new Option('No services are available yet', ''));
                    return;
                }
                serviceSelect.add(new Option('Choose a service', ''));
                services.forEach(service => {
                    serviceSelect.add(new Option(`${service.service_name} — ₱${Number(service.price).toFixed(2)} / ${service.pricing_unit}`, service.service_id));
                });
            })
            .catch(error => {
                serviceSelect.replaceChildren(new Option('Services are temporarily unavailable', ''));
                bookingResult.textContent = error.message;
            });

        function machineState(value) {
            const key = String(value || '').trim().toLowerCase().replace(/[_-]+/g, ' ');
            const states = {
                available: ['Available', 'is-available', true],
                idle: ['Available', 'is-available', true],
                ready: ['Available', 'is-available', true],
                'in use': ['In use', 'is-in-use', true],
                occupied: ['In use', 'is-in-use', true],
                running: ['In use', 'is-in-use', true],
                busy: ['In use', 'is-in-use', true],
                maintenance: ['Maintenance', 'is-maintenance', false],
                offline: ['Offline', 'is-offline', false],
                error: ['Offline', 'is-offline', false]
            };
            return states[key] || ['Status unknown', 'is-unknown', false];
        }

        function machinePhoto(picture) {
            const base = machineGrid.dataset.imageBase;
            const fallback = new URL('img/machine.png', base);
            try {
                const image = new URL(String(picture || 'img/machine.png').replace(/^\/+/, ''), base);
                return image.origin === fallback.origin ? image.href : fallback.href;
            } catch {
                return fallback.href;
            }
        }

        function machineEstimate(machine) {
            if (machine.cycle_finished_at) return 'Cycle finished · staff confirmation pending';
            if (!machine.cycle_started_at || !Number(machine.estimated_cycle_minutes)) return 'Estimated availability: time not set';
            const start = new Date(String(machine.cycle_started_at).replace(' ', 'T'));
            if (Number.isNaN(start.getTime())) return 'Estimated availability: time unavailable';
            const finish = new Date(start.getTime() + Number(machine.estimated_cycle_minutes) * 60000);
            if (finish <= new Date()) return 'Estimated finish passed · staff confirmation pending';
            return `Estimated cycle finish around ${finish.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })} · staff confirms availability`;
        }

        function setScheduleMode(isInUse) {
            scheduledField.hidden = !isInUse;
            scheduledInput.required = isInUse;
            scheduleHelp.textContent = isInUse
                ? 'This machine is in use. Choose a time in the future. Your request will stay pending until the machine is available.'
                : 'Leave blank to request service as soon as possible.';
            if (!isInUse) scheduledInput.value = '';
        }

        function nextLocalTime() {
            const now = new Date();
            now.setMinutes(Math.ceil((now.getMinutes() + 1) / 15) * 15, 0, 0);
            const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
            return local.toISOString().slice(0, 16);
        }

        async function openBooking(machine) {
            const [statusLabel, statusClass, canBook] = machineState(machine.status);
            if (!customerCanBook || !canBook) return;

            bookingForm.reset();
            bookingResult.textContent = '';
            bookingMachineId.value = machine.machine_id;
            bookingMachineName.textContent = machine.machine_name || `Machine ${machine.machine_id}`;
            bookingMachineState.textContent = `Status: ${statusLabel}`;
            bookingMachineState.className = `booking-machine-state ${statusClass}`;
            document.querySelector('#machineBookingTitle').textContent = `Book ${machine.machine_name || `Machine ${machine.machine_id}`}`;
            setScheduleMode(statusClass === 'is-in-use');
            scheduledInput.min = nextLocalTime();
            await ensureBootstrapModal();
            bookingModal.show();
        }

        function renderMachines(machines) {
            if (!machines.length) {
                machineGrid.innerHTML = '<p class="customer-machine-message">No machines have been registered yet.</p>';
                return;
            }

            const fragment = document.createDocumentFragment();
            machines.forEach(machine => {
            const [label, stateClass, statusAllowsBooking] = machineState(machine.status);
            const canBook = customerCanBook && statusAllowsBooking;
                const card = document.createElement('article');
                card.className = 'customer-machine-item';
                const image = document.createElement('img');
                image.className = 'customer-machine-picture';
                image.src = machinePhoto(machine.picture);
                image.alt = '';
                image.loading = 'lazy';

                const details = document.createElement('div');
                details.className = 'customer-machine-details';
                const name = document.createElement('strong');
                name.textContent = machine.machine_name || `Machine ${machine.machine_id}`;
                const type = document.createElement('span');
                type.className = 'customer-machine-type';
                type.textContent = machine.machine_type || 'Laundry machine';
                const status = document.createElement('span');
                status.className = `customer-machine-pill ${stateClass}`;
                const dot = document.createElement('i');
                dot.setAttribute('aria-hidden', 'true');
                status.append(dot, document.createTextNode(label));
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'customer-machine-book-btn';
                button.disabled = !canBook;
                button.textContent = !customerCanBook
                    ? 'Customer sign-in required'
                    : stateClass === 'is-in-use'
                    ? 'Book for later'
                    : (canBook ? 'Book this machine' : (stateClass === 'is-maintenance' ? 'Under maintenance' : 'Unavailable'));
                button.setAttribute('aria-label', canBook
                    ? `${button.textContent}: ${name.textContent}`
                    : (!customerCanBook ? `${name.textContent}: customer sign-in required to book` : `${name.textContent} is ${label.toLowerCase()}`));
                button.addEventListener('click', () => openBooking(machine).catch(() => { bookingResult.textContent = 'The booking form could not be opened. Please refresh and try again.'; }));
                details.append(name, type, status);
                if (machine.sensor_connection) {
                    const connection = document.createElement('span');
                    connection.className = `customer-machine-connection is-${String(machine.sensor_connection).toLowerCase()}`;
                    connection.textContent = `Sensor ${machine.sensor_connection}`;
                    details.append(connection);
                }
                if (stateClass === 'is-in-use') {
                    const estimate = document.createElement('span');
                    estimate.className = 'customer-machine-estimate';
                    estimate.textContent = machineEstimate(machine);
                    details.append(estimate);
                }
                details.append(button);
                card.append(image, details);
                fragment.append(card);
            });
            machineGrid.replaceChildren(fragment);
        }

        let hasMachineUpdate = false;
        async function refreshCustomerMachines() {
            try {
                const response = await fetch(api.machines, { cache: 'no-store', headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Machine status could not be loaded.');
                const machines = await response.json();
                if (!Array.isArray(machines)) throw new Error('Machine status response was invalid.');
                renderMachines(machines);
                hasMachineUpdate = true;
                machineUpdate.innerHTML = `<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Updated ${new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })} · every 5 sec`;
                machineMessage.textContent = 'Status is read from the shop database.';
            } catch {
                if (!hasMachineUpdate) machineGrid.innerHTML = '<p class="customer-machine-message">Machine availability is temporarily unavailable.</p>';
                machineMessage.textContent = hasMachineUpdate
                    ? 'Could not refresh. Showing the last successful machine status.'
                    : 'Unable to connect to machine status.';
            } finally {
                window.setTimeout(refreshCustomerMachines, 5000);
            }
        }
        const initialMachines = JSON.parse(document.querySelector('#initial-machine-data').textContent || '[]');
        renderMachines(initialMachines);
        hasMachineUpdate = initialMachines.length > 0;
        machineUpdate.textContent = 'Showing latest saved status';
        refreshCustomerMachines();

        bookingForm.addEventListener('submit', async event => {
            event.preventDefault();
            const submitButton = bookingForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            bookingResult.textContent = 'Submitting your booking request…';
            try {
                const response = await fetch(api.book, {
                    method: 'POST',
                    body: new FormData(bookingForm),
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' }
                });
                const result = await response.json();
                if (result.code === 'schedule_required') {
                    setScheduleMode(true);
                    scheduledInput.min = nextLocalTime();
                    scheduledInput.focus();
                }
                bookingResult.textContent = result.success
                    ? `${result.message} Tracking number: ${result.tracking_no}.`
                    : (result.message || 'Your booking could not be submitted.');
                bookingResult.classList.toggle('is-success', Boolean(result.success));
                bookingResult.classList.toggle('is-error', !result.success);
                if (result.success) {
                    bookingForm.reset();
                    window.setTimeout(() => bookingModal.hide(), 1800);
                }
            } catch {
                bookingResult.textContent = 'Your booking could not be submitted. Please try again.';
                bookingResult.classList.add('is-error');
            } finally {
                submitButton.disabled = false;
            }
        });
    </script>
</body>
</html>






