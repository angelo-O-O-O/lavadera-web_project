<main class="main-content">
    <header class="page-header">
        <div>
            <p class="eyebrow"><?= $section === 'dashboard' ? 'OVERVIEW' : 'WORKSPACE' ?></p>
            <h1 class="mb-1">
                <?= $section === 'orders'
                    ? 'Orders'
                    : ($section === 'customers'
                        ? 'Customer Management'
                        : ($section === 'services'
                            ? 'Services &amp; Pricing Management'
                            : ($section === 'machines'
                                ? 'Washing Machine Management'
                                : ($section === 'reports'
                                    ? 'Sales &amp; Financial Reports'
                                    : admin_e(ucfirst($section)))))) ?>
            </h1>
            <p class="page-subtitle mb-0">
                <?= $section === 'dashboard'
                    ? 'Welcome back, ' . admin_e($name) . '.'
                    : ($section === 'customers'
                        ? 'View registered customer records and order activities.'
                        : ($section === 'orders'
                            ? 'Manage your laundry shop orders.'
                            : ($section === 'services'
                                ? 'Create, edit, price, and enable or disable laundry offerings for your shop.'
                                : ($section === 'machines'
                                    ? 'Monitor real-time machine activity, status indicators, and operational conditions.'
                                    : ($section === 'reports'
                                        ? 'Comprehensive analytics, revenue breakdowns, and business summaries.'
                                        : 'Manage your laundry shop ' . strtolower(admin_e($section)) . '.'))))) ?>
            </p>
        </div>

        <div class="page-header-actions">
            <?php if ($section === 'dashboard'): ?>
                <label class="view-sales-control">
                    <span>View Sales:</span>
                    <select id="salesPeriod" class="form-select">
                        <option value="monthly" <?= ($salesPeriod ?? 'monthly') === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="weekly" <?= ($salesPeriod ?? '') === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="yearly" <?= ($salesPeriod ?? '') === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                    </select>
                </label>
            <?php endif; ?>

            <?php if ($section === 'reports'): ?>
                <label class="view-sales-control">
                    <span>Report Range:</span>
                    <select id="reportPeriod" class="form-select">
                        <option value="monthly" <?= ($salesPeriod ?? 'monthly') === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="weekly" <?= ($salesPeriod ?? '') === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="yearly" <?= ($salesPeriod ?? '') === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                    </select>
                </label>
            <?php endif; ?>

            <?php if ($section === 'machines'): ?>
                <button class="add-service-button" type="button" id="addMachineButton">
                    <span aria-hidden="true">＋</span> Add New Machine
                </button>
            <?php endif; ?>

            <?php if ($section === 'services'): ?>
                <button class="add-service-button" type="button" id="addServiceButton">
                    <span aria-hidden="true">＋</span> Add New Service
                </button>
            <?php elseif (!in_array($section, ['machines', 'reports'], true)): ?>
                <div class="date-chip">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2" />
                        <path d="M16 3v4M8 3v4M3 10h18" />
                    </svg>
                    <span><?= date('l, F j, Y') ?></span>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger admin-alert" role="alert">
            <span class="alert-icon" aria-hidden="true">!</span><?= admin_e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($section === 'orders'): ?>
        <?php if (!empty($_SESSION['message'])): ?>
            <div class="alert alert-info admin-alert" role="status">
                <?= admin_e((string) $_SESSION['message']) ?>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <section class="admin-card table-card">
            <div class="table-card-heading">
                <div>
                    <h2>Laundry Bookings &amp; Tracking</h2>
                    <p class="page-subtitle mb-0">Weigh each arrival, confirm its price, then move it through the service stages.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table admin-table mb-0">
                    <thead>
                        <tr>
                            <th>Booking &amp; Status</th>
                            <th>Service &amp; Add-ons</th>
                            <th>Fulfillment &amp; Machines</th>
                            <th>Weight (kg)</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="6" class="empty-row">No orders found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order):
                                $orderId = (int) ($order['order_id'] ?? 0);
                                $status = (string) ($order['order_status'] ?? 'Pending');
                                $needsWasher = (int) ($order['needs_washer'] ?? 0) === 1;
                                $needsDryer = (int) ($order['needs_dryer'] ?? 0) === 1;
                                $needsFolding = (int) ($order['needs_folding'] ?? 0) === 1;
                                $deliveryMethod = (string) ($order['delivery_method'] ?? 'Pickup');
                                $readyStatus = $deliveryMethod === 'Delivery' ? 'Ready for Delivery' : 'Ready for Pickup';
                                $weightVal = (float) ($order['weight_load'] ?? 0);
                                $hasSavedWeight = $weightVal > 0 && $status !== 'Pending';

                                $nextStatus = match ($status) {
                                    'Confirmed' => $hasSavedWeight ? ($needsWasher ? 'Washing' : ($needsDryer ? 'Drying' : ($needsFolding ? 'Folding' : $readyStatus))) : '',
                                    'Washing' => $needsDryer ? 'Drying' : ($needsFolding ? 'Folding' : $readyStatus),
                                    'Drying' => $needsFolding ? 'Folding' : $readyStatus,
                                    'Folding' => $readyStatus,
                                    'Ready for Pickup', 'Ready for Delivery' => 'Completed',
                                    default => '',
                                };

                                $nextLabel = match ($status) {
                                    'Confirmed' => $nextStatus === 'Washing' ? 'Start washing' : ($nextStatus !== '' ? 'Move to ' . strtolower($nextStatus) : ''),
                                    'Washing' => $nextStatus === 'Drying' ? 'Done washing' : 'Move to ' . strtolower($nextStatus),
                                    'Drying' => $nextStatus === 'Folding' ? 'Done drying' : 'Move to ' . strtolower($nextStatus),
                                    'Folding' => 'Ready (' . strtolower($deliveryMethod) . ')',
                                    'Ready for Pickup', 'Ready for Delivery' => 'Mark completed',
                                    default => '',
                                };

                                $canEditWeight = in_array($status, ['Pending', 'Confirmed'], true);
                                $showLockedWeightView = $status === 'Confirmed' && $weightVal > 0;
                                $isClosed = in_array($status, ['Completed', 'Cancelled'], true);
                                $pricingUnit = (string) ($order['pricing_unit'] ?? 'per_kg');
                                $servicePrice = (float) ($order['service_price'] ?? 0);
                                $addonTotal = (float) ($order['addon_total'] ?? 0);
                                $unitLabel = match ($pricingUnit) {
                                    'per_5kg' => '/ 5kg',
                                    'per_7kg' => '/ 7kg',
                                    default => '/ kg',
                                };
                                $hasConfirmedPrice = $weightVal > 0 && $status !== 'Pending' && isset($order['total_price']) && $order['total_price'] !== null;
                            ?>
                                <tr data-order-row="<?= $orderId ?>">
                                    <td>
                                        <div>
                                            <strong><?= admin_e((string) ($order['tracking_no'] ?? '')) ?></strong>
                                            <span>• <?= admin_e($status) ?></span>
                                        </div>
                                        <small>
                                            <?= admin_e((string) ($order['full_name'] ?? 'Customer')) ?>
                                            <?php if (!empty($order['created_at'])): ?>
                                                • <?= admin_e(date('M j, g:i A', strtotime((string) $order['created_at']))) ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>

                                    <td>
                                        <div><strong><?= admin_e((string) ($order['service_name'] ?? 'Laundry Service')) ?></strong></div>
                                        <?php if ($servicePrice > 0): ?>
                                            <small>₱<?= number_format($servicePrice, 2) ?> <?= admin_e($unitLabel) ?></small>
                                        <?php endif; ?>
                                        <?php if (!empty($order['addon_names'])): ?>
                                            <div><small>+ <?= admin_e((string) $order['addon_names']) ?> (₱<?= number_format($addonTotal, 2) ?>)</small></div>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div><strong><?= admin_e($deliveryMethod) ?></strong></div>
                                        <?php if (!empty($order['washer_name']) || !empty($order['dryer_name'])): ?>
                                            <small>
                                                <?= admin_e(implode(', ', array_filter([
                                                    !empty($order['washer_name']) ? 'Washer: ' . $order['washer_name'] : '',
                                                    !empty($order['dryer_name']) ? 'Dryer: ' . $order['dryer_name'] : '',
                                                ]))) ?>
                                            </small>
                                        <?php elseif (!empty($order['queue_position'])): ?>
                                            <small>Queue #<?= (int) $order['queue_position'] ?> (<?= admin_e((string) ($order['queue_lane'] ?? '')) ?>)</small>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($canEditWeight): ?>
                                            <?php if ($showLockedWeightView): ?>
                                                <div class="d-flex align-items-center gap-2" id="weight-view-<?= $orderId ?>">
                                                    <span><strong><?= number_format($weightVal, 2) ?> kg</strong></span>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        data-enable-weight-edit="<?= $orderId ?>"
                                                    >Edit</button>
                                                </div>
                                            <?php endif; ?>

                                            <form
                                                method="post"
                                                action="actions.php?action=order-workflow"
                                                id="weight-form-<?= $orderId ?>"
                                                class="d-flex align-items-center gap-1"
                                                style="<?= $showLockedWeightView ? 'display:none !important;' : '' ?>"
                                            >
                                                <?= admin_csrf() ?>
                                                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                                <input type="hidden" name="workflow_action" value="confirm-weight">
                                                <input
                                                    type="number"
                                                    name="weight_load"
                                                    step="0.01"
                                                    min="0.01"
                                                    max="1000"
                                                    class="form-control weight-input"
                                                    style="width:86px;"
                                                    value="<?= $weightVal > 0 ? admin_e(number_format($weightVal, 2, '.', '')) : '' ?>"
                                                    placeholder="0.00"
                                                    data-order-id="<?= $orderId ?>"
                                                    data-unit-price="<?= $servicePrice ?>"
                                                    data-pricing-unit="<?= admin_e($pricingUnit) ?>"
                                                    data-addon-total="<?= $addonTotal ?>"
                                                    data-has-saved-price="<?= $hasConfirmedPrice ? '1' : '0' ?>"
                                                    required
                                                >
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                                <?php if ($showLockedWeightView): ?>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-light"
                                                        data-cancel-weight-edit="<?= $orderId ?>"
                                                    >Cancel</button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span><?= $weightVal > 0 ? number_format($weightVal, 2) . ' kg' : '—' ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div>
                                            <strong id="order-price-<?= $orderId ?>">
                                                <?= $hasConfirmedPrice
                                                    ? '₱' . number_format((float) $order['total_price'], 2)
                                                    : 'Pending weight' ?>
                                            </strong>
                                        </div>
                                        <small id="order-price-status-<?= $orderId ?>"><?= $hasConfirmedPrice ? 'Confirmed' : 'Unconfirmed' ?></small>
                                    </td>

                                    <td>
                                        <?php if ($isClosed): ?>
                                            <small>Order closed.</small>
                                        <?php else: ?>
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                <?php if ($nextStatus !== '' && $nextLabel !== ''): ?>
                                                    <form method="post" action="actions.php?action=order-workflow" class="m-0">
                                                        <?= admin_csrf() ?>
                                                        <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                                        <input type="hidden" name="order_status" value="<?= admin_e($nextStatus) ?>">
                                                        <button type="submit" class="btn btn-sm btn-success"><?= admin_e($nextLabel) ?></button>
                                                    </form>
                                                <?php endif; ?>

                                                <form method="post" action="actions.php?action=order-workflow" class="m-0" onsubmit="return confirm('Cancel this order?');">
                                                    <?= admin_csrf() ?>
                                                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                                    <input type="hidden" name="order_status" value="Cancelled">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                function computeOrderPrice(weight, unitPrice, pricingUnit, addonTotal) {
                    if (!weight || weight <= 0) return null;
                    var packageSize = 0;
                    if (pricingUnit === 'per_5kg') packageSize = 5;
                    if (pricingUnit === 'per_7kg') packageSize = 7;
                    var baseTotal = packageSize > 0
                        ? Math.ceil(weight / packageSize) * unitPrice
                        : weight * unitPrice;
                    return Math.round((baseTotal + addonTotal) * 100) / 100;
                }

                document.querySelectorAll('.weight-input').forEach(function (input) {
                    var updateLivePrice = function () {
                        var orderId = input.getAttribute('data-order-id');
                        var unitPrice = parseFloat(input.getAttribute('data-unit-price') || '0');
                        var pricingUnit = input.getAttribute('data-pricing-unit') || 'per_kg';
                        var addonTotal = parseFloat(input.getAttribute('data-addon-total') || '0');
                        var hasSavedPrice = input.getAttribute('data-has-saved-price') === '1';
                        var rawVal = input.value.trim();
                        var weight = rawVal === '' ? NaN : parseFloat(rawVal);
                        var priceEl = document.getElementById('order-price-' + orderId);
                        var statusEl = document.getElementById('order-price-status-' + orderId);
                        if (!priceEl) return;

                        var computed = computeOrderPrice(weight, unitPrice, pricingUnit, addonTotal);
                        if (computed === null) {
                            priceEl.textContent = 'Pending weight';
                            if (statusEl) statusEl.textContent = 'Unconfirmed';
                        } else {
                            priceEl.textContent = '₱' + computed.toLocaleString('en-PH', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                            if (statusEl) {
                                statusEl.textContent = hasSavedPrice ? 'Confirmed' : 'Estimated (click Save)';
                            }
                        }
                    };

                    input.addEventListener('input', updateLivePrice);
                    if (input.value.trim() !== '') {
                        updateLivePrice();
                    }
                });

                document.querySelectorAll('[data-enable-weight-edit]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var orderId = btn.getAttribute('data-enable-weight-edit');
                        var viewEl = document.getElementById('weight-view-' + orderId);
                        var formEl = document.getElementById('weight-form-' + orderId);
                        if (viewEl) viewEl.style.setProperty('display', 'none', 'important');
                        if (formEl) {
                            formEl.style.setProperty('display', 'flex', 'important');
                            var inp = formEl.querySelector('.weight-input');
                            if (inp) inp.focus();
                        }
                    });
                });

                document.querySelectorAll('[data-cancel-weight-edit]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var orderId = btn.getAttribute('data-cancel-weight-edit');
                        var viewEl = document.getElementById('weight-view-' + orderId);
                        var formEl = document.getElementById('weight-form-' + orderId);
                        if (formEl) formEl.style.setProperty('display', 'none', 'important');
                        if (viewEl) viewEl.style.setProperty('display', 'flex', 'important');
                    });
                });
            });
        </script>

    <?php elseif ($section === 'machines'): ?>
        <?php if (!empty($rows)): ?>
            <section class="machine-grid" id="machine-status-board" data-status-url="<?= admin_base_url('actions.php?action=machine-statuses') ?>" aria-label="Washing machines">
                <?php foreach ($rows as $machine): ?>
                    <article class="machine-card" data-machine-id="<?= (int) $machine['machine_id'] ?>">
                        <span class="machine-icon" aria-hidden="true">▦</span>
                        <div class="machine-card-copy">
                            <span class="eyebrow">MACHINE <?= admin_e(str_pad((string) $machine['machine_id'], 2, '0', STR_PAD_LEFT)) ?></span>
                            <h2><?= admin_e($machine['machine_name']) ?></h2>
                            <p><?= admin_e($machine['machine_type'] ?? 'Washer') ?></p>
                        </div>

                        <form method="post" action="<?= admin_url('machine-update') ?>">
                            <?= admin_csrf() ?>
                            <input type="hidden" name="machine_id" value="<?= (int) $machine['machine_id'] ?>">
                            <select name="status" class="machine-status-select" aria-label="Update <?= admin_e($machine['machine_name']) ?> status" onchange="this.form.submit()">
                                <?php foreach (['Available', 'In Use', 'Maintenance'] as $status): ?>
                                    <option <?= (string) $machine['status'] === $status ? 'selected' : '' ?>><?= admin_e($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <form method="post" action="<?= admin_url('machine-update') ?>" class="machine-cycle-controls" data-cycle-control>
                            <?= admin_csrf() ?>
                            <input type="hidden" name="machine_id" value="<?= (int) $machine['machine_id'] ?>">
                            <input type="hidden" name="status" value="<?= $machine['status'] === 'Available' ? 'In Use' : 'Available' ?>" data-cycle-target-status>
                            <button type="submit" class="machine-cycle-test-button <?= $machine['status'] === 'Available' ? 'is-start' : 'is-end' ?>" data-cycle-test-button <?= in_array($machine['status'], ['Available', 'In Use'], true) ? '' : 'hidden' ?>>
                                <?= $machine['status'] === 'Available' ? 'Start cycle' : 'End cycle' ?>
                            </button>
                        </form>

                        <div class="machine-cycle-alert<?= !empty($machine['cycle_finished_at']) ? ' is-finished' : '' ?>" role="status">
                            <p data-cycle-message>
                                <?= !empty($machine['cycle_finished_at']) ? 'Cycle may have finished — check the machine.' : 'Cycle completion alerts appear here.' ?>
                            </p>
                            <form method="post" action="<?= admin_url('machines/cycle/acknowledge') ?>">
                                <?= admin_csrf() ?>
                                <input type="hidden" name="machine_id" value="<?= (int) $machine['machine_id'] ?>">
                                <button type="submit" data-cycle-ack <?= empty($machine['cycle_finished_at']) ? 'disabled' : '' ?>>Acknowledge alert</button>
                            </form>
                        </div>

                        <form method="post" action="<?= admin_url('machines/estimate') ?>" class="machine-estimate-form">
                            <?= admin_csrf() ?>
                            <input type="hidden" name="machine_id" value="<?= (int) $machine['machine_id'] ?>">
                            <label>Estimated cycle duration (minutes)
                                <input type="number" name="estimated_cycle_minutes" min="1" max="600" value="<?= admin_e((string) ($machine['estimated_cycle_minutes'] ?? '')) ?>" placeholder="Set to show client ETA">
                            </label>
                            <button type="submit">Save estimate</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>
            <p id="machine-status-update" class="page-subtitle mt-3" role="status">Machine status refreshes from the database every five seconds.</p>
        <?php else: ?>
            <section class="machine-empty-state">
                <span class="machine-icon" aria-hidden="true">▦</span>
                <div>
                    <h2>No Washing Machines Registered</h2>
                    <p>Add your first washer or dryer unit to monitor its availability and condition.</p>
                </div>
            </section>
        <?php endif; ?>

        <dialog class="customer-edit-dialog machine-dialog" id="machineDialog">
            <form method="post" action="<?= admin_url('machines/save') ?>" class="customer-edit-form">
                <?= admin_csrf() ?>
                <div class="customer-dialog-heading">
                    <div><h2>Add New Washing Machine</h2></div>
                    <button class="dialog-close" type="button" id="closeMachineDialog" aria-label="Close">×</button>
                </div>
                <label>Machine Name
                    <input class="form-control" name="machine_name" maxlength="100" placeholder="e.g. Washer 01" required>
                </label>
                <label>Machine Type
                    <select class="form-select" name="machine_type">
                        <option>Washer</option>
                        <option>Dryer</option>
                    </select>
                </label>
                <label>Initial Status
                    <select class="form-select" name="status">
                        <option>Available</option>
                        <option>Maintenance</option>
                    </select>
                </label>
                <button class="machine-save-button" type="submit">Save Machine</button>
            </form>
        </dialog>

    <?php elseif ($section === 'settings'): ?>
        <div class="settings-feedback settings-success" role="status"><?= admin_e(session()->getFlashdata('settings_success') ?? '') ?></div>
        <div class="settings-feedback settings-error" role="alert"><?= admin_e(session()->getFlashdata('settings_error') ?? '') ?></div>

        <section class="settings-panel mb-4" aria-labelledby="admin-profile-title">
            <header>
                <span class="settings-panel-icon">♙</span>
                <div>
                    <h2 id="admin-profile-title">Admin Profile Settings</h2>
                    <p>Update the administrator account details and sign-in password.</p>
                </div>
            </header>
            <form method="post" action="<?= admin_url('settings/profile/save') ?>" class="settings-form">
                <?= admin_csrf() ?>
                <div class="settings-fields">
                    <label>Full name
                        <input class="form-control" name="full_name" maxlength="150" value="<?= admin_e($adminProfile['full_name'] ?? '') ?>" required>
                    </label>
                    <label>Email address
                        <input class="form-control" type="email" name="email" maxlength="190" value="<?= admin_e($adminProfile['email'] ?? '') ?>" required>
                    </label>
                    <label>Phone number
                        <input class="form-control" name="phone" maxlength="11" value="<?= admin_e($adminProfile['phone'] ?? '') ?>">
                    </label>
                </div>
                <div class="settings-password-fields">
                    <label>Current password
                        <input class="form-control" type="password" name="current_password" autocomplete="current-password" placeholder="Required only to change password">
                    </label>
                    <label>New password
                        <input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current password">
                    </label>
                    <label>Confirm new password
                        <input class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password">
                    </label>
                </div>
                <button class="settings-save-button" type="submit">Save Admin Profile</button>
            </form>
        </section>

        <section class="settings-panel mb-4" aria-labelledby="shop-settings-title">
            <header>
                <span class="settings-panel-icon">⌂</span>
                <div>
                    <h2 id="shop-settings-title">Shop Management</h2>
                    <p>Manage the shop information shown to customers.</p>
                </div>
            </header>
            <form method="post" action="<?= admin_url('settings/shop/save') ?>" class="settings-form">
                <?= admin_csrf() ?>
                <div class="settings-fields">
                    <label>Shop name
                        <input class="form-control" name="shop_name" maxlength="150" value="<?= admin_e($shopSettings['shop_name'] ?? 'Lavadera Laundry Shop') ?>" required>
                    </label>
                    <label>Contact email
                        <input class="form-control" type="email" name="contact_email" maxlength="190" value="<?= admin_e($shopSettings['contact_email'] ?? 'support@lavadera.com') ?>" required>
                    </label>
                    <label>Operating hours
                        <input class="form-control" name="operating_hours" maxlength="255" value="<?= admin_e($shopSettings['operating_hours'] ?? 'Mon - Sun: 8:00 AM - 8:00 PM') ?>" required>
                    </label>
                    <label>Payment methods
                        <input class="form-control" name="payment_methods" maxlength="255" value="<?= admin_e($shopSettings['payment_methods'] ?? 'Cash, GCash') ?>" required>
                    </label>
                </div>
                <button class="settings-save-button" type="submit">Save Shop Settings</button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($section === 'customers' && isset($rows)): ?>
        <?php if ($message = session()->getFlashdata('message')): ?>
            <div class="alert alert-info admin-alert" role="status"><?= admin_e($message) ?></div>
        <?php endif; ?>

        <section class="summary-grid customer-summary mb-4" aria-label="Customer summary">
            <article class="summary-card orders-stat">
                <span class="summary-label">Total customers</span>
                <strong><?= number_format((int) ($totalCustomers ?? 0)) ?></strong>
            </article>
            <article class="summary-card revenue-stat">
                <span class="summary-label">Active customers</span>
                <strong><?= number_format((int) ($activeCustomers ?? 0)) ?></strong>
            </article>
            <article class="summary-card customers-stat">
                <span class="summary-label">Total revenue</span>
                <strong>₱<?= number_format((float) ($customerRevenue ?? 0), 2) ?></strong>
            </article>
        </section>

        <section class="admin-card table-card customer-table-card">
            <div class="table-responsive">
                <table class="table admin-table customer-table mb-0">
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th>Contact Information</th>
                            <th>Total Orders</th>
                            <th>Total Spent</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rows === []): ?>
                            <tr><td colspan="6" class="empty-row">No registered customers yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $customer): $custActive = (int) $customer['is_active'] === 1; ?>
                            <tr>
                                <td>
                                    <div class="customer-name-cell">
                                        <span class="customer-avatar"><?= admin_e(strtoupper(substr((string) $customer['full_name'], 0, 1))) ?></span>
                                        <span>
                                            <strong><?= admin_e($customer['full_name']) ?></strong>
                                            <small>Joined <?= admin_e(date('M j, Y', strtotime($customer['created_at']))) ?></small>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <strong class="customer-email"><?= admin_e($customer['email']) ?></strong>
                                    <small class="customer-phone"><?= admin_e($customer['phone'] ?? '') ?></small>
                                </td>
                                <td><span class="orders-count-pill"><?= number_format((int) $customer['total_orders']) ?> orders</span></td>
                                <td class="customer-spent">₱<?= number_format((float) $customer['total_spent'], 2) ?></td>
                                <td>
                                    <span class="customer-status <?= $custActive ? 'is-active' : 'is-inactive' ?>">
                                        <i></i><?= $custActive ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="service-actions">
                                        <form method="post" action="<?= admin_url('customers/delete') ?>" onsubmit="return confirm('Delete this customer account? If they have order history, it will be deactivated instead.')">
                                            <?= admin_csrf() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $customer['user_id'] ?>">
                                            <button class="service-action delete-service" type="submit" title="Delete customer">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" /></svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($section === 'dashboard' && isset($total)): ?>
        <section class="summary-grid dashboard-stats mb-4" aria-label="Shop summary">
            <article class="summary-card revenue-stat">
                <span class="summary-label">Monthly revenue</span>
                <strong>₱<?= number_format((float) $revenue, 2) ?></strong>
            </article>
            <article class="summary-card orders-stat">
                <span class="summary-label">Total orders</span>
                <strong><?= number_format((int) $total) ?></strong>
            </article>
            <article class="summary-card pending-stat">
                <span class="summary-label">Pending orders</span>
                <strong><?= number_format((int) $pending) ?></strong>
            </article>
            <article class="summary-card customers-stat">
                <span class="summary-label">Registered customers</span>
                <strong><?= number_format((int) $customers) ?></strong>
            </article>
        </section>

        <?php
            $values = $salesValues ?? [0, 0, 0, 0];
            $labels = $salesLabels ?? ['Week 1', 'Week 2', 'Week 3', 'Week 4'];
            $pointCount = max(1, count($values));
            $maximum = max(array_map('floatval', $values)) ?: 1;
            $left = 64;
            $right = 930;
            $top = 24;
            $bottom = 204;
            $points = [];
            foreach ($values as $index => $value) {
                $x = $pointCount === 1 ? ($left + $right) / 2 : $left + ($right - $left) * $index / ($pointCount - 1);
                $y = $bottom - ((float) $value / $maximum) * ($bottom - $top);
                $points[] = ['x' => $x, 'y' => $y, 'value' => (float) $value, 'label' => $labels[$index] ?? ''];
            }
        ?>

        <section class="admin-card sales-card mb-4" aria-labelledby="sales-title">
            <header class="sales-card-heading">
                <h2 id="sales-title"><?= admin_e(ucfirst($salesPeriod ?? 'monthly')) ?> Sales Overview</h2>
                <span><?= admin_e(strtoupper($salesPeriod ?? 'monthly')) ?> REPORT</span>
            </header>
            <div class="sales-chart-wrap">
                <svg class="sales-chart" viewBox="0 0 960 260" role="img" aria-label="Sales by <?= admin_e($salesPeriod ?? 'month') ?> period">
                    <?php for ($tick = 0; $tick <= 4; $tick++):
                        $y = $top + ($bottom - $top) * $tick / 4;
                        $tickValue = $maximum * (4 - $tick) / 4;
                    ?>
                        <line class="chart-grid-line" x1="<?= $left ?>" y1="<?= $y ?>" x2="<?= $right ?>" y2="<?= $y ?>" />
                        <text class="chart-axis-label" x="5" y="<?= $y + 4 ?>">₱<?= number_format($tickValue, 0) ?></text>
                    <?php endfor; ?>
                    <polyline class="chart-line" points="<?= admin_e(implode(' ', array_map(static fn($point) => round($point['x'], 1) . ',' . round($point['y'], 1), $points))) ?>" />
                    <?php foreach ($points as $point): ?>
                        <circle class="chart-point" cx="<?= $point['x'] ?>" cy="<?= $point['y'] ?>" r="5" />
                        <text class="chart-axis-label chart-x-label" x="<?= $point['x'] ?>" y="239" text-anchor="middle"><?= admin_e($point['label']) ?></text>
                    <?php endforeach; ?>
                </svg>
            </div>
        </section>

    <?php elseif ($section === 'reports' && isset($completedOrders, $cancelledOrders, $reportRows)): ?>
        <section class="summary-grid report-summary mb-4" aria-label="Report summary">
            <article class="summary-card revenue-stat">
                <span class="summary-label"><?= admin_e(strtoupper($salesPeriod ?? 'monthly')) ?> REVENUE</span>
                <strong>₱<?= number_format((float) $revenue, 2) ?></strong>
                <span class="report-stat-icon">▱</span>
            </article>
            <article class="summary-card orders-stat">
                <span class="summary-label">COMPLETED ORDERS</span>
                <strong><?= number_format((int) $completedOrders) ?></strong>
                <span class="report-stat-icon">✓</span>
            </article>
            <article class="summary-card cancelled-stat">
                <span class="summary-label">CANCELLED ORDERS</span>
                <strong><?= number_format((int) $cancelledOrders) ?></strong>
                <span class="report-stat-icon">×</span>
            </article>
        </section>

        <?php $maxSales = max(1, ...array_map('floatval', $salesValues ?? [0])); ?>

        <section class="report-panels mb-4">
            <article class="admin-card popular-services-card">
                <h2><span>◇</span> Most Popular Services</h2>
                <?php if (empty($popularServices)): ?>
                    <p class="report-empty">No service data available for this period.</p>
                <?php else: ?>
                    <ul class="popular-service-list">
                        <?php foreach ($popularServices as $service): ?>
                            <li>
                                <span><?= admin_e($service['service_name'] ?? 'Service') ?></span>
                                <strong><?= number_format((int) $service['orders']) ?> orders</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>

            <article class="admin-card report-chart-card">
                <header class="table-card-heading">
                    <h2><span>▮</span> Sales Trend Overview</h2>
                    <span class="report-period-pill"><?= admin_e(strtoupper($salesPeriod ?? 'monthly')) ?> REPORT</span>
                </header>
                <div class="report-chart" role="img" aria-label="Sales trend overview">
                    <?php foreach (($salesValues ?? []) as $i => $value): ?>
                        <div class="report-chart-column">
                            <span class="report-bar-value">₱<?= number_format((float) $value, 0) ?></span>
                            <div class="report-bar-track"><i style="height:<?= max(2, (float) $value / $maxSales * 100) ?>%"></i></div>
                            <span class="report-bar-label"><?= admin_e($salesLabels[$i] ?? '') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>

        <section class="admin-card table-card report-breakdown">
            <div class="table-card-heading">
                <h2><?= admin_e(ucfirst($salesPeriod ?? 'monthly')) ?> Sales Breakdown</h2>
            </div>
            <div class="table-responsive">
                <table class="table admin-table mb-0">
                    <thead>
                        <tr>
                            <th>Time Period / Date</th>
                            <th>Completed Orders</th>
                            <th>Sales Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($reportLabels ?? []) as $i => $label): ?>
                            <tr>
                                <td><?= admin_e($label) ?></td>
                                <td><?= number_format((int) ($reportRows[$i]['orders'] ?? 0)) ?></td>
                                <td>₱<?= number_format((float) ($reportRows[$i]['sales'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php elseif (isset($total)): ?>
        <div class="summary-grid mb-4">
            <article class="summary-card">
                <span class="summary-label">Total orders</span>
                <strong><?= number_format((int) $total) ?></strong>
            </article>
            <article class="summary-card">
                <span class="summary-label">Pending</span>
                <strong><?= number_format((int) $pending) ?></strong>
            </article>
            <article class="summary-card">
                <span class="summary-label">Revenue</span>
                <strong>₱<?= number_format((float) $revenue, 2) ?></strong>
            </article>
        </div>
    <?php endif; ?>

    <?php if ($section === 'services' && isset($rows)): ?>
        <?php if ($message = session()->getFlashdata('message')): ?>
            <div class="alert alert-info admin-alert" role="status"><?= admin_e($message) ?></div>
        <?php endif; ?>

        <section class="admin-card table-card services-table-card">
            <div class="table-responsive">
                <table class="table admin-table services-table mb-0">
                    <thead>
                        <tr>
                            <th>Service Name</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Pricing Unit</th>
                            <th>Est. Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rows === []): ?>
                            <tr><td colspan="7" class="empty-row">No services have been added yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $service):
                            $serviceId = (int) ($service['service_id'] ?? $service['id'] ?? 0);
                            $active = (int) ($service['is_active'] ?? 1) === 1;
                            $unit = ['per_kg' => 'Per Kg', 'per_5kg' => 'Per 5kg', 'per_7kg' => 'Per 7kg'][$service['pricing_unit'] ?? 'per_kg'] ?? admin_e($service['pricing_unit'] ?? 'per_kg');
                        ?>
                            <tr>
                                <td><strong><?= admin_e($service['service_name'] ?? '') ?></strong></td>
                                <td><?= admin_e($service['description'] ?? '') ?></td>
                                <td>₱<?= number_format((float) ($service['price'] ?? 0), 2) ?></td>
                                <td><?= $unit ?></td>
                                <td><?= !empty($service['estimated_time_minutes']) ? (int) $service['estimated_time_minutes'] . ' mins' : '—' ?></td>
                                <td><?= $active ? 'Active' : 'Inactive' ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary edit-service-btn"
                                            data-id="<?= $serviceId ?>"
                                            data-name="<?= admin_e($service['service_name'] ?? '') ?>"
                                            data-description="<?= admin_e($service['description'] ?? '') ?>"
                                            data-price="<?= admin_e((string) ($service['price'] ?? '0')) ?>"
                                            data-unit="<?= admin_e($service['pricing_unit'] ?? 'per_kg') ?>"
                                            data-minutes="<?= admin_e((string) ($service['estimated_time_minutes'] ?? '')) ?>"
                                            data-active="<?= $active ? '1' : '0' ?>"
                                        >Edit</button>
                                        <form method="post" action="<?= admin_url('services/delete') ?>" class="m-0" data-delete-service-form>
                                            <?= admin_csrf() ?>
                                            <input type="hidden" name="service_id" value="<?= $serviceId ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <dialog class="customer-edit-dialog" id="serviceDialog">
            <form method="post" action="<?= admin_url('services/save') ?>" class="customer-edit-form">
                <?= admin_csrf() ?>
                <input type="hidden" name="service_id" id="serviceId">
                <div class="customer-dialog-heading">
                    <div>
                        <p class="eyebrow">SERVICE CATALOG</p>
                        <h2 id="serviceDialogTitle">Add New Service</h2>
                    </div>
                    <button class="dialog-close" type="button" id="closeServiceDialog" aria-label="Close">×</button>
                </div>
                <label>Service Name
                    <input class="form-control" name="service_name" id="serviceName" maxlength="120" required>
                </label>
                <label>Description
                    <input class="form-control" name="description" id="serviceDescription" maxlength="255" placeholder="e.g. Clothes, thin pillowcases">
                </label>
                <label>Price (₱)
                    <input class="form-control" type="number" step="0.01" min="0" name="price" id="servicePrice" required>
                </label>
                <label>Pricing Unit
                    <select class="form-select" name="pricing_unit" id="servicePricingUnit">
                        <option value="per_kg">Per Kg</option>
                        <option value="per_5kg">Per 5kg</option>
                        <option value="per_7kg">Per 7kg</option>
                    </select>
                </label>
                <label>Estimated Time (minutes)
                    <input class="form-control" type="number" min="1" max="1440" name="estimated_time_minutes" id="serviceMinutes" placeholder="Optional">
                </label>
                <label class="service-active-check">
                    <input type="checkbox" name="is_active" id="serviceActive" value="1" checked> Active service
                </label>
                <div class="customer-dialog-actions">
                    <button class="customer-action" type="button" id="cancelServiceEdit">Cancel</button>
                    <button class="customer-action edit-customer" type="submit">Save service</button>
                </div>
            </form>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var dialog = document.getElementById('serviceDialog');
                var addBtn = document.getElementById('addServiceButton');
                var closeBtn = document.getElementById('closeServiceDialog');
                var cancelBtn = document.getElementById('cancelServiceEdit');

                document.querySelectorAll('[data-delete-service-form]').forEach(function (form) {
                    form.addEventListener('submit', function (e) {
                        if (!window.confirm('Delete this service?')) {
                            e.preventDefault();
                        }
                    });
                });

                if (!dialog) return;

                function openDialog(mode, data) {
                    document.getElementById('serviceDialogTitle').textContent = mode === 'edit' ? 'Edit Service' : 'Add New Service';
                    document.getElementById('serviceId').value = data && data.id ? data.id : '';
                    document.getElementById('serviceName').value = data && data.name ? data.name : '';
                    document.getElementById('serviceDescription').value = data && data.description ? data.description : '';
                    document.getElementById('servicePrice').value = data && data.price ? data.price : '';
                    document.getElementById('servicePricingUnit').value = data && data.unit ? data.unit : 'per_kg';
                    document.getElementById('serviceMinutes').value = data && data.minutes ? data.minutes : '';
                    document.getElementById('serviceActive').checked = data ? data.active === '1' : true;
                    if (typeof dialog.showModal === 'function') {
                        dialog.showModal();
                    } else {
                        dialog.setAttribute('open', 'open');
                    }
                }

                function closeDialog() {
                    if (typeof dialog.close === 'function') {
                        dialog.close();
                    } else {
                        dialog.removeAttribute('open');
                    }
                }

                if (addBtn) {
                    addBtn.addEventListener('click', function () {
                        openDialog('add', null);
                    });
                }

                document.querySelectorAll('.edit-service-btn').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        openDialog('edit', {
                            id: btn.getAttribute('data-id'),
                            name: btn.getAttribute('data-name'),
                            description: btn.getAttribute('data-description'),
                            price: btn.getAttribute('data-price'),
                            unit: btn.getAttribute('data-unit'),
                            minutes: btn.getAttribute('data-minutes'),
                            active: btn.getAttribute('data-active')
                        });
                    });
                });

                if (closeBtn) closeBtn.addEventListener('click', closeDialog);
                if (cancelBtn) cancelBtn.addEventListener('click', closeDialog);
            });
        </script>
    <?php endif; ?>
</main>