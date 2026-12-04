<main class="main-content">
        <header class="page-header">
            <div><p class="eyebrow"><?= $section === 'dashboard' ? 'OVERVIEW' : 'WORKSPACE' ?></p><h1 class="mb-1"><?= $section === 'orders' ? 'Orders' : ($section === 'customers' ? 'Customer Management' : ($section === 'services' ? 'Services &amp; Pricing Management' : ($section === 'machines' ? 'Washing Machine Management' : ($section === 'reports' ? 'Sales &amp; Financial Reports' : admin_e(ucfirst($section)))))) ?></h1><p class="page-subtitle mb-0"><?= $section === 'dashboard' ? 'Welcome back, ' . admin_e($name) . '.' : ($section === 'customers' ? 'View registered customer records and order activities.' : ($section === 'orders' ? 'Manage your laundry shop orders.' : ($section === 'services' ? 'Create, edit, price, and enable or disable laundry offerings for your shop.' : ($section === 'machines' ? 'Monitor real-time machine activity, status indicators, and operational conditions.' : ($section === 'reports' ? 'Comprehensive analytics, revenue breakdowns, and business summaries.' : 'Manage your laundry shop ' . strtolower(admin_e($section)) . '.'))))) ?></p></div>
            <div class="page-header-actions">
                <?php if ($section === 'dashboard'): ?><label class="view-sales-control"><span>View Sales:</span><select id="salesPeriod" class="form-select"><option value="monthly" <?= ($salesPeriod ?? 'monthly') === 'monthly' ? 'selected' : '' ?>>Monthly</option><option value="weekly" <?= ($salesPeriod ?? '') === 'weekly' ? 'selected' : '' ?>>Weekly</option><option value="yearly" <?= ($salesPeriod ?? '') === 'yearly' ? 'selected' : '' ?>>Yearly</option></select></label><?php endif ?>
                <?php if ($section === 'reports'): ?><label class="view-sales-control"><span>Report Range:</span><select id="reportPeriod" class="form-select"><option value="monthly" <?= ($salesPeriod ?? 'monthly') === 'monthly' ? 'selected' : '' ?>>Monthly</option><option value="weekly" <?= ($salesPeriod ?? '') === 'weekly' ? 'selected' : '' ?>>Weekly</option><option value="yearly" <?= ($salesPeriod ?? '') === 'yearly' ? 'selected' : '' ?>>Yearly</option></select></label><?php endif ?>
                <?php if ($section === 'machines'): ?><button class="add-service-button" type="button" id="addMachineButton"><span aria-hidden="true">＋</span> Add New Machine</button><?php endif ?>
                <?php if ($section === 'services'): ?><button class="add-service-button" type="button" id="addServiceButton"><span aria-hidden="true">＋</span> Add New Service</button><?php elseif (!in_array($section,['machines','reports'],true)): ?><div class="date-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg><span><?= date('l, F j, Y') ?></span></div><?php endif ?>
            </div>
        </header>
        <?php if (!empty($error)): ?><div class="alert alert-danger admin-alert" role="alert"><span class="alert-icon" aria-hidden="true">!</span><?= admin_e($error) ?></div><?php endif ?>
        <?php if ($section==='machines'): ?>
            <?php if (!empty($rows)): ?>
                <section class="machine-grid" id="machine-status-board" data-status-url="<?= admin_base_url('actions.php?action=machine-statuses') ?>" aria-label="Washing machines">
                    <?php foreach ($rows as $machine): ?>
                        <article class="machine-card" data-machine-id="<?= (int)$machine['machine_id'] ?>">
                            <span class="machine-icon" aria-hidden="true">▦</span>
                            <div class="machine-card-copy">
                                <span class="eyebrow">MACHINE <?= admin_e(str_pad((string)$machine['machine_id'],2,'0',STR_PAD_LEFT)) ?></span>
                                <h2><?= admin_e($machine['machine_name']) ?></h2>
                                <p><?= admin_e($machine['machine_type'] ?? 'Washer') ?></p>
                            </div>
                            <form method="post" action="<?= admin_url('machine-update') ?>">
                                <?= admin_csrf() ?>
                                <input type="hidden" name="machine_id" value="<?= (int)$machine['machine_id'] ?>">
                                <select name="status" class="machine-status-select" aria-label="Update <?= admin_e($machine['machine_name']) ?> status" onchange="this.form.submit()">
                                    <?php foreach (['Available','In Use','Maintenance'] as $status): ?><option <?= (string)$machine['status']===$status?'selected':'' ?>><?= admin_e($status) ?></option><?php endforeach ?>
                                </select>
                            </form>
                            <form method="post" action="<?= admin_url('machine-update') ?>" class="machine-cycle-controls" data-cycle-control>
                                <?= admin_csrf() ?><input type="hidden" name="machine_id" value="<?= (int)$machine['machine_id'] ?>">
                                <input type="hidden" name="status" value="<?= $machine['status']==='Available'?'In Use':'Available' ?>" data-cycle-target-status>
                                <button type="submit" class="machine-cycle-test-button <?= $machine['status']==='Available'?'is-start':'is-end' ?>" data-cycle-test-button <?= in_array($machine['status'], ['Available','In Use'], true)?'':'hidden' ?>><?= $machine['status']==='Available'?'Start cycle':'End cycle' ?></button>
                            </form>
                            <div class="machine-cycle-alert<?= !empty($machine['cycle_finished_at']) ? ' is-finished' : '' ?>" role="status">
                                <p data-cycle-message><?= !empty($machine['cycle_finished_at']) ? 'Cycle may have finished — check the machine.' : 'Cycle completion alerts appear here.' ?></p>
                                <form method="post" action="<?= admin_url('machines/cycle/acknowledge') ?>"><?= admin_csrf() ?><input type="hidden" name="machine_id" value="<?= (int)$machine['machine_id'] ?>"><button type="submit" data-cycle-ack <?= empty($machine['cycle_finished_at']) ? 'disabled' : '' ?>>Acknowledge alert</button></form>
                            </div>
                            <form method="post" action="<?= admin_url('machines/estimate') ?>" class="machine-estimate-form">
                                <?= admin_csrf() ?><input type="hidden" name="machine_id" value="<?= (int)$machine['machine_id'] ?>">
                                <label>Estimated cycle duration (minutes)<input type="number" name="estimated_cycle_minutes" min="1" max="600" value="<?= admin_e((string)($machine['estimated_cycle_minutes'] ?? '')) ?>" placeholder="Set to show client ETA"></label>
                                <button type="submit">Save estimate</button>
                            </form>
                        </article>
                    <?php endforeach ?>
                </section>
                <p id="machine-status-update" class="page-subtitle mt-3" role="status">Machine status refreshes from the database every five seconds.</p>
            <?php else: ?>
                <section class="machine-empty-state"><span class="machine-icon" aria-hidden="true">▦</span><div><h2>No Washing Machines Registered</h2><p>Add your first washer or dryer unit to monitor its availability and condition.</p></div></section>
            <?php endif ?>
            <dialog class="customer-edit-dialog machine-dialog" id="machineDialog"><form method="post" action="<?= admin_url('machines/save') ?>" class="customer-edit-form"><?= admin_csrf() ?><div class="customer-dialog-heading"><div><h2>Add New Washing Machine</h2></div><button class="dialog-close" type="button" id="closeMachineDialog" aria-label="Close">×</button></div><label>Machine Name<input class="form-control" name="machine_name" maxlength="100" placeholder="e.g. Washer 01" required></label><label>Machine Type<select class="form-select" name="machine_type"><option>Washer</option><option>Dryer</option></select></label><label>Initial Status<select class="form-select" name="status"><option>Available</option><option>Maintenance</option></select></label><button class="machine-save-button" type="submit">Save Machine</button></form></dialog>
        <?php elseif ($section==='settings'): ?>
            <div class="settings-feedback settings-success" role="status"><?= admin_e(session()->getFlashdata('settings_success') ?? '') ?></div>
            <div class="settings-feedback settings-error" role="alert"><?= admin_e(session()->getFlashdata('settings_error') ?? '') ?></div>
            <section class="settings-panel mb-4" aria-labelledby="admin-profile-title">
                <header><span class="settings-panel-icon">♙</span><div><h2 id="admin-profile-title">Admin Profile Settings</h2><p>Update the administrator account details and sign-in password.</p></div></header>
                <form method="post" action="<?= admin_url('settings/profile/save') ?>" class="settings-form"><?= admin_csrf() ?>
                    <div class="settings-fields">
                        <label>Full name<input class="form-control" name="full_name" maxlength="150" value="<?= admin_e($adminProfile['full_name'] ?? '') ?>" required></label>
                        <label>Email address<input class="form-control" type="email" name="email" maxlength="190" value="<?= admin_e($adminProfile['email'] ?? '') ?>" required></label>
                        <label>Phone number<input class="form-control" name="phone" maxlength="11" value="<?= admin_e($adminProfile['phone'] ?? '') ?>"></label>
                    </div>
                    <div class="settings-password-fields">
                        <label>Current password<input class="form-control" type="password" name="current_password" autocomplete="current-password" placeholder="Required only to change password"></label>
                        <label>New password<input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current password"></label>
                        <label>Confirm new password<input class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password"></label>
                    </div>
                    <button class="settings-save-button" type="submit">Save Admin Profile</button>
                </form>
            </section>
            <section class="settings-panel mb-4" aria-labelledby="shop-settings-title">
                <header><span class="settings-panel-icon">⌂</span><div><h2 id="shop-settings-title">Shop Management</h2><p>Manage the shop information shown to customers.</p></div></header>
                <form method="post" action="<?= admin_url('settings/shop/save') ?>" class="settings-form"><?= admin_csrf() ?>
                    <div class="settings-fields">
                        <label>Shop name<input class="form-control" name="shop_name" maxlength="150" value="<?= admin_e($shopSettings['shop_name'] ?? 'Lavadera Laundry Shop') ?>" required></label>
                        <label>Contact email<input class="form-control" type="email" name="contact_email" maxlength="190" value="<?= admin_e($shopSettings['contact_email'] ?? 'support@lavadera.com') ?>" required></label>
                        <label>Operating hours<input class="form-control" name="operating_hours" maxlength="255" value="<?= admin_e($shopSettings['operating_hours'] ?? 'Mon - Sun: 8:00 AM - 8:00 PM') ?>" required></label>
                        <label>Payment methods<input class="form-control" name="payment_methods" maxlength="255" value="<?= admin_e($shopSettings['payment_methods'] ?? 'Cash, GCash') ?>" required></label>
                    </div>
                    <button class="settings-save-button" type="submit">Save Shop Settings</button>
                </form>
            </section>
        <?php endif ?>
        <?php if ($section === 'customers' && isset($rows)): ?>
            <?php if ($message = session()->getFlashdata('message')): ?>
                <div class="alert alert-info admin-alert" role="status"><?= admin_e($message) ?></div>
            <?php endif ?>
            <section class="summary-grid customer-summary mb-4" aria-label="Customer summary">
                <article class="summary-card orders-stat"><span class="summary-label">Total customers</span><strong><?= number_format((int)$totalCustomers) ?></strong></article>
                <article class="summary-card revenue-stat"><span class="summary-label">Active customers</span><strong><?= number_format((int)$activeCustomers) ?></strong></article>
                <article class="summary-card customers-stat"><span class="summary-label">Total revenue</span><strong>₱<?= number_format((float)$customerRevenue,2) ?></strong></article>
            </section>
            <section class="admin-card table-card customer-table-card">
                <div class="table-responsive"><table class="table admin-table customer-table mb-0">
                    <thead><tr><th>Customer Name</th><th>Contact Information</th><th>Total Orders</th><th>Total Spent</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if ($rows === []): ?><tr><td colspan="6" class="empty-row">No registered customers yet.</td></tr><?php endif ?>
                    <?php foreach ($rows as $customer): $custActive = (int)$customer['is_active'] === 1; ?>
                        <tr>
                            <td><div class="customer-name-cell"><span class="customer-avatar"><?= admin_e(strtoupper(substr((string)$customer['full_name'],0,1))) ?></span><span><strong><?= admin_e($customer['full_name']) ?></strong><small>Joined <?= admin_e(date('M j, Y',strtotime($customer['created_at']))) ?></small></span></div></td>
                            <td><strong class="customer-email"><?= admin_e($customer['email']) ?></strong><small class="customer-phone"><?= admin_e($customer['phone'] ?? '') ?></small></td>
                            <td><span class="orders-count-pill"><?= number_format((int)$customer['total_orders']) ?> orders</span></td>
                            <td class="customer-spent">₱<?= number_format((float)$customer['total_spent'],2) ?></td>
                            <td><span class="customer-status <?= $custActive ? 'is-active' : 'is-inactive' ?>"><i></i><?= $custActive ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <div class="service-actions">
                                    <button class="service-action edit-customer" type="button"
                                        data-id="<?= (int)$customer['user_id'] ?>"
                                        data-name="<?= admin_e($customer['full_name']) ?>"
                                        data-email="<?= admin_e($customer['email']) ?>"
                                        data-phone="<?= admin_e($customer['phone'] ?? '') ?>"
                                        data-active="<?= $custActive ? '1' : '0' ?>">✎ Edit</button>
                                    <form method="post" action="<?= admin_url('customers/delete') ?>" onsubmit="return confirm('Delete this customer account? If they have order history, it will be deactivated instead.')">
                                        <?= admin_csrf() ?>
                                        <input type="hidden" name="user_id" value="<?= (int)$customer['user_id'] ?>">
                                        <button class="service-action delete-service" type="submit" title="Delete customer">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table></div>
            </section>
            <dialog class="customer-edit-dialog" id="customerDialog">
                <form method="post" action="<?= admin_url('customers/save') ?>" class="customer-edit-form">
                    <?= admin_csrf() ?>
                    <input type="hidden" name="user_id" id="customerId">
                    <div class="customer-dialog-heading">
                        <div><p class="eyebrow">CUSTOMER RECORDS</p><h2 id="customerDialogTitle">Edit Customer</h2></div>
                        <button class="dialog-close" type="button" id="closeCustomerDialog" aria-label="Close">×</button>
                    </div>
                    <label>Full name<input class="form-control" name="full_name" id="customerName" maxlength="150" required></label>
                    <label>Email address<input class="form-control" type="email" name="email" id="customerEmail" maxlength="190" required></label>
                    <label>Phone number<input class="form-control" name="phone" id="customerPhone" maxlength="11" pattern="09[0-9]{9}" placeholder="09XXXXXXXXX"></label>
                    <label class="service-active-check"><input type="checkbox" name="is_active" id="customerActive" value="1"> Active customer account</label>
                    <div class="customer-dialog-actions">
                        <button class="customer-action" type="button" id="cancelCustomerEdit">Cancel</button>
                        <button class="customer-action edit-customer" type="submit">Save customer</button>
                    </div>
                </form>
            </dialog>
        <?php endif ?>
        <?php if ($section === 'dashboard' && isset($total)): ?>
            <section class="summary-grid dashboard-stats mb-4" aria-label="Shop summary">
                <article class="summary-card revenue-stat"><span class="summary-label">Monthly revenue</span><strong>₱<?= number_format((float)$revenue,2) ?></strong></article>
                <article class="summary-card orders-stat"><span class="summary-label">Total orders</span><strong><?= number_format((int)$total) ?></strong></article>
                <article class="summary-card pending-stat"><span class="summary-label">Pending orders</span><strong><?= number_format((int)$pending) ?></strong></article>
                <article class="summary-card customers-stat"><span class="summary-label">Registered customers</span><strong><?= number_format((int)$customers) ?></strong></article>
            </section>
            <?php
                $values=$salesValues ?? [0,0,0,0];
                $labels=$salesLabels ?? ['Week 1','Week 2','Week 3','Week 4'];
                $pointCount=max(1,count($values));
                $maximum=max(array_map('floatval',$values)) ?: 1;
                $left=64; $right=930; $top=24; $bottom=204;
                $points=[];
                foreach ($values as $index=>$value) {
                    $x=$pointCount===1 ? ($left+$right)/2 : $left+($right-$left)*$index/($pointCount-1);
                    $y=$bottom-((float)$value/$maximum)*($bottom-$top);
                    $points[]=['x'=>$x,'y'=>$y,'value'=>(float)$value,'label'=>$labels[$index] ?? ''];
                }
            ?>
            <section class="admin-card sales-card mb-4" aria-labelledby="sales-title">
                <header class="sales-card-heading"><h2 id="sales-title"><?= admin_e(ucfirst($salesPeriod ?? 'monthly')) ?> Sales Overview</h2><span><?= admin_e(strtoupper($salesPeriod ?? 'monthly')) ?> REPORT</span></header>
                <div class="sales-chart-wrap">
                    <svg class="sales-chart" viewBox="0 0 960 260" role="img" aria-label="Sales by <?= admin_e($salesPeriod ?? 'month') ?> period">
                        <?php for ($tick=0;$tick<=4;$tick++): $y=$top+($bottom-$top)*$tick/4; $tickValue=$maximum*(4-$tick)/4; ?>
                            <line class="chart-grid-line" x1="<?= $left ?>" y1="<?= $y ?>" x2="<?= $right ?>" y2="<?= $y ?>" />
                            <text class="chart-axis-label" x="5" y="<?= $y+4 ?>">₱<?= number_format($tickValue,0) ?></text>
                        <?php endfor ?>
                        <polyline class="chart-line" points="<?= admin_e(implode(' ',array_map(static fn($point)=>round($point['x'],1).','.round($point['y'],1),$points))) ?>" />
                        <?php foreach ($points as $point): ?>
                            <circle class="chart-point" cx="<?= $point['x'] ?>" cy="<?= $point['y'] ?>" r="5" />
                            <text class="chart-axis-label chart-x-label" x="<?= $point['x'] ?>" y="239" text-anchor="middle"><?= admin_e($point['label']) ?></text>
                        <?php endforeach ?>
                    </svg>
                </div>
            </section>
        <?php elseif ($section === 'reports' && isset($completedOrders, $cancelledOrders, $reportRows)): ?>
            <section class="summary-grid report-summary mb-4" aria-label="Report summary"><article class="summary-card revenue-stat"><span class="summary-label"><?= admin_e(strtoupper($salesPeriod ?? 'monthly')) ?> REVENUE</span><strong>₱<?= number_format((float)$revenue,2) ?></strong><span class="report-stat-icon">▱</span></article><article class="summary-card orders-stat"><span class="summary-label">COMPLETED ORDERS</span><strong><?= number_format((int)$completedOrders) ?></strong><span class="report-stat-icon">✓</span></article><article class="summary-card cancelled-stat"><span class="summary-label">CANCELLED ORDERS</span><strong><?= number_format((int)$cancelledOrders) ?></strong><span class="report-stat-icon">×</span></article></section>
            <?php $maxSales=max(1,...array_map('floatval',$salesValues ?? [0])); ?>
            <section class="report-panels mb-4"><article class="admin-card popular-services-card"><h2><span>◇</span> Most Popular Services</h2><?php if (empty($popularServices)): ?><p class="report-empty">No service data available for this period.</p><?php else: ?><ul class="popular-service-list"><?php foreach ($popularServices as $service): ?><li><span><?= admin_e($service['service_name'] ?? 'Service') ?></span><strong><?= number_format((int)$service['orders']) ?> orders</strong></li><?php endforeach ?></ul><?php endif ?></article><article class="admin-card report-chart-card"><header class="table-card-heading"><h2><span>▮</span> Sales Trend Overview</h2><span class="report-period-pill"><?= admin_e(strtoupper($salesPeriod ?? 'monthly')) ?> REPORT</span></header><div class="report-chart" role="img" aria-label="Sales trend overview"><?php foreach (($salesValues ?? []) as $i=>$value): ?><div class="report-chart-column"><span class="report-bar-value">₱<?= number_format((float)$value,0) ?></span><div class="report-bar-track"><i style="height:<?= max(2,(float)$value/$maxSales*100) ?>%"></i></div><span class="report-bar-label"><?= admin_e($salesLabels[$i] ?? '') ?></span></div><?php endforeach ?></div></article></section>
            <section class="admin-card table-card report-breakdown"><div class="table-card-heading"><h2><?= admin_e(ucfirst($salesPeriod ?? 'monthly')) ?> Sales Breakdown</h2></div><div class="table-responsive"><table class="table admin-table mb-0"><thead><tr><th>Time Period / Date</th><th>Completed Orders</th><th>Sales Total</th></tr></thead><tbody><?php foreach (($reportLabels ?? []) as $i=>$label): ?><tr><td><?= admin_e($label) ?></td><td><?= number_format((int)($reportRows[$i]['orders'] ?? 0)) ?></td><td>₱<?= number_format((float)($reportRows[$i]['sales'] ?? 0),2) ?></td></tr><?php endforeach ?></tbody></table></div></section>
        <?php elseif (isset($total)): ?>
            <div class="summary-grid mb-4"><article class="summary-card"><span class="summary-label">Total orders</span><strong><?= number_format((int)$total) ?></strong></article><article class="summary-card"><span class="summary-label">Pending</span><strong><?= number_format((int)$pending) ?></strong></article><article class="summary-card"><span class="summary-label">Revenue</span><strong>₱<?= number_format((float)$revenue,2) ?></strong></article></div>
        <?php endif ?>
        <?php if ($section === 'services' && isset($rows)): ?>
            <?php if ($message=session()->getFlashdata('message')): ?><div class="alert alert-info admin-alert" role="status"><?= admin_e($message) ?></div><?php endif ?>
            <section class="admin-card table-card services-table-card"><div class="table-responsive"><table class="table admin-table services-table mb-0">
                <thead><tr><th>Service Name</th><th>Description</th><th>Price</th><th>Pricing Unit</th><th>Est. Time</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php if ($rows === []): ?><tr><td colspan="7" class="empty-row">No services have been added yet.</td></tr><?php endif ?>
                <?php foreach ($rows as $service): $active=(int)$service['is_active']===1; $unit=['per_kg'=>'Per Kg','per_5kg'=>'Per 5kg','per_7kg'=>'Per 7kg'][$service['pricing_unit']] ?? admin_e($service['pricing_unit']); ?>
                    <tr><td><div class="service-name-cell"><span class="service-icon" aria-hidden="true">♧</span><strong><?= admin_e($service['service_name']) ?></strong></div></td><td><?= admin_e($service['description'] ?? '') ?></td><td class="service-price">₱<?= number_format((float)$service['price'],2) ?></td><td><span class="pricing-unit-pill"><?= admin_e($unit) ?></span></td><td><?= !empty($service['estimated_time_minutes']) ? (int)$service['estimated_time_minutes'] . ' min' : '—' ?></td><td><span class="customer-status <?= $active?'is-active':'is-inactive' ?>"><i></i><?= $active?'Active':'Inactive' ?></span></td><td><div class="service-actions">
                        <button class="service-action edit-service" type="button" data-id="<?= (int)$service['service_id'] ?>" data-name="<?= admin_e($service['service_name']) ?>" data-category="<?= admin_e($service['laundry_category'] ?? '') ?>" data-description="<?= admin_e($service['description'] ?? '') ?>" data-price="<?= admin_e((string)$service['price']) ?>" data-unit="<?= admin_e($service['pricing_unit']) ?>" data-active="<?= $active?'1':'0' ?>" data-estimated="<?= admin_e((string)($service['estimated_time_minutes'] ?? '')) ?>" aria-label="Edit <?= admin_e($service['service_name']) ?>">✎ Edit</button>
                        <form method="post" action="<?= admin_url('services/delete') ?>" onsubmit="return confirm('Delete this service? If it has order history, it will be disabled instead.')"><?= admin_csrf() ?><input type="hidden" name="service_id" value="<?= (int)$service['service_id'] ?>"><button class="service-action delete-service" type="submit" aria-label="Delete <?= admin_e($service['service_name']) ?>" title="Delete service"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg><span>Delete</span></button></form>
                    </div></td></tr>
                <?php endforeach ?>
                </tbody></table></div></section>
            <dialog class="customer-edit-dialog service-edit-dialog" id="serviceDialog"><form method="post" action="<?= admin_url('services/save') ?>" class="customer-edit-form"><?= admin_csrf() ?><input type="hidden" name="service_id" id="serviceId"><div class="customer-dialog-heading"><div><p class="eyebrow">SERVICE CATALOG</p><h2 id="serviceDialogTitle">Add New Service</h2></div><button class="dialog-close" type="button" id="closeServiceDialog" aria-label="Close">×</button></div>
                <label>Service name<input class="form-control" name="service_name" id="serviceName" maxlength="150" required></label><label>Description<input class="form-control" name="description" id="serviceDescription"></label>
                <label>Category<select class="form-select" name="laundry_category" id="serviceCategory"><option value="">No category</option><option value="clothes_pillowcases">Clothes &amp; pillowcases</option><option value="blankets_comforters_bedcovers">Blankets &amp; bed covers</option></select></label>
                <div class="service-form-row"><label>Price<input class="form-control" type="number" name="price" id="servicePrice" min="0" step="0.01" required></label><label>Pricing unit<select class="form-select" name="pricing_unit" id="serviceUnit"><option value="per_kg">Per Kg</option><option value="per_5kg">Per 5kg</option><option value="per_7kg">Per 7kg</option></select></label></div>
                <label>Estimated time (minutes)<input class="form-control" type="number" name="estimated_time_minutes" id="serviceEstimated" min="1" max="600" placeholder="Optional"></label><label class="service-active-check"><input type="checkbox" name="is_active" id="serviceActive" value="1" checked> Active and available to customers</label><div class="customer-dialog-actions"><button class="customer-action" type="button" id="cancelServiceEdit">Cancel</button><button class="customer-action edit-customer" type="submit">Save service</button></div>
            </form></dialog>
            <section class="addon-section-toolbar" aria-label="Add-on management"><div class="addon-toolbar-copy"><p class="eyebrow">OPTIONAL EXTRAS</p><h2>Service Add-ons</h2><p>Manage optional charges available during booking.</p></div><button class="add-service-button" type="button" id="addAddonButton"><span aria-hidden="true">＋</span> Add Add-on</button></section>
            <section class="admin-card table-card services-table-card addon-table-card"><div class="table-responsive"><table class="table admin-table services-table mb-0"><thead><tr><th>Add-on</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php if (empty($addons)): ?><tr><td colspan="4" class="empty-row">No add-ons have been added yet.</td></tr><?php endif ?>
                <?php foreach (($addons ?? []) as $addon): $addonActive=(int)$addon['is_active']===1; ?><tr><td><strong><?= admin_e($addon['addon_name']) ?></strong></td><td class="service-price">₱<?= number_format((float)$addon['price'],2) ?></td><td><span class="customer-status <?= $addonActive?'is-active':'is-inactive' ?>"><i></i><?= $addonActive?'Active':'Inactive' ?></span></td><td><div class="service-actions"><button class="service-action edit-addon" type="button" data-id="<?= (int)$addon['addon_id'] ?>" data-name="<?= admin_e($addon['addon_name']) ?>" data-price="<?= admin_e((string)$addon['price']) ?>" data-active="<?= $addonActive?'1':'0' ?>"><span aria-hidden="true">✎</span> Edit</button><form method="post" action="<?= admin_url('addons/delete') ?>" onsubmit="return confirm('Delete this add-on?')"><?= admin_csrf() ?><input type="hidden" name="addon_id" value="<?= (int)$addon['addon_id'] ?>"><button class="service-action delete-service" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg><span>Delete</span></button></form></div></td></tr><?php endforeach ?>
            </tbody></table></div></section>
            <dialog class="customer-edit-dialog service-edit-dialog" id="addonDialog"><form method="post" action="<?= admin_url('addons/save') ?>" class="customer-edit-form"><?= admin_csrf() ?><input type="hidden" name="addon_id" id="addonId"><div class="customer-dialog-heading"><div><p class="eyebrow">SERVICE CATALOG</p><h2 id="addonDialogTitle">Add Add-on</h2></div><button class="dialog-close" type="button" id="closeAddonDialog" aria-label="Close">×</button></div><label>Add-on name<input class="form-control" id="addonName" name="addon_name" maxlength="100" required></label><label>Price<input class="form-control" id="addonPrice" type="number" name="price" min="0" step="0.01" required></label><label class="service-active-check"><input type="checkbox" id="addonActive" name="is_active" value="1" checked> Active and available to customers</label><div class="customer-dialog-actions"><button class="customer-action" type="button" id="cancelAddonDialog">Cancel</button><button class="customer-action edit-customer" id="saveAddonButton" type="submit">Save add-on</button></div></form></dialog>
        <?php elseif ($section==='orders' && isset($orders)): ?>
            <?php if ($message=session()->getFlashdata('message')): ?><div class="alert alert-info alert-dismissible fade show admin-alert" role="status"><?=admin_e($message)?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button></div><?php endif ?>
            <section class="admin-card table-card customer-table-card">
                <div class="table-card-heading">
                    <div>
                        <h2>Laundry Bookings &amp; Tracking</h2>
                        <p class="page-subtitle mb-0">Weigh each arrival, confirm its price, then move it through the service stages.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table customer-table orders-refined-table mb-0">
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
                            <?php if($orders===[]): ?><tr><td colspan="6" class="empty-row" data-label="Orders">No customer bookings yet.</td></tr><?php endif ?>
                            <?php foreach($orders as $row):
                                $orderId=(int)$row['order_id'];
                                $current=(string)$row['order_status'];
                                $isClosed=in_array($current,['Completed','Cancelled'],true);
                                $ready=$row['delivery_method']==='Delivery'?'Ready for Delivery':'Ready for Pickup';
                                $nextOptions=match($current){
                                    'Confirmed'=>(int)$row['needs_washer']===1?['Washing']:['Drying'],
                                    'Washing'=>(int)$row['needs_dryer']===1?['Drying']:((int)$row['needs_folding']===1?['Folding']:[$ready]),
                                    'Drying'=>(int)$row['needs_folding']===1?['Folding']:[$ready],
                                    'Folding'=>[$ready],
                                    'Ready for Pickup','Ready for Delivery'=>['Completed'],
                                    default=>[]
                                };
                                $prevStage=match($current){
                                    'Washing'=>'Confirmed',
                                    'Drying'=>(int)$row['needs_washer']===1?'Washing':'Confirmed',
                                    'Folding'=>(int)$row['needs_dryer']===1?'Drying':((int)$row['needs_washer']===1?'Washing':'Confirmed'),
                                    'Ready for Pickup','Ready for Delivery'=>(int)$row['needs_folding']===1?'Folding':((int)$row['needs_dryer']===1?'Drying':((int)$row['needs_washer']===1?'Washing':'Confirmed')),
                                    'Completed'=>$ready,
                                    default=>null
                                };
                                $nextStage=$nextOptions[0]??null;
                                $nextButtonLabel=match($nextStage){
                                    'Washing'=>'Done washing',
                                    'Drying'=>'Done drying',
                                    'Folding'=>'Done folding',
                                    'Ready for Pickup','Ready for Delivery'=>'Done',
                                    'Completed'=>'Done',
                                    default=>'Done'
                                };
                                $canCancel=!$isClosed;
                                $canConfirmWeight=in_array($current,['Pending','Confirmed'],true);
                                $statusClass=match(strtolower($current)){
                                    'pending'=>'is-pending',
                                    'confirmed'=>'is-confirmed',
                                    'washing','drying','folding','waiting for dryer'=>'is-processing',
                                    'ready for pickup','ready for delivery'=>'is-ready',
                                    'completed'=>'is-active',
                                    'cancelled'=>'is-inactive',
                                    default=>'is-inactive'
                                };
                                $divisor=match($row['pricing_unit']){'per_5kg'=>5,'per_7kg'=>7,default=>1};
                                $unitPrice=(float)($row['service_price']??0);
                                $addonTotal=(float)($row['addon_total']??0);
                                $estTotal=$row['weight_load']!==null ? round((($divisor>1 ? ceil((float)$row['weight_load']/$divisor)*$unitPrice : (float)$row['weight_load']*$unitPrice)+$addonTotal),2) : null;
                                $priceConfirmed=$row['total_price'] !== null;
                                $initialPriceSub=$priceConfirmed ? 'Confirmed' : 'Pending';
                            ?>
                                <tr data-unit-price="<?=admin_e((string)$unitPrice)?>" data-divisor="<?=$divisor?>" data-addon-total="<?=admin_e((string)$addonTotal)?>">
                                    <td data-label="Booking &amp; Status">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <strong><?=admin_e($row['tracking_no'])?></strong>
                                            <span class="customer-status <?=$statusClass?>"><i></i><?=admin_e($current)?></span>
                                        </div>
                                        <small class="d-block text-muted mt-1"><?=admin_e($row['full_name']??'Customer')?> • <?=admin_e(date('M j, g:i A',strtotime($row['created_at'])))?></small>
                                    </td>
                                    <td data-label="Service &amp; Add-ons">
                                        <strong><?=admin_e($row['service_name'] ?? 'Service')?></strong>
                                        <small class="d-block text-muted">₱<?=number_format($unitPrice, 2)?> <?= $divisor > 1 ? '/ '.$divisor.'kg' : '/ kg' ?></small>
                                        <?php if (!empty($row['addon_names'])): ?><small class="d-block text-muted">+ <?=admin_e($row['addon_names'])?> (₱<?=number_format($addonTotal, 2)?>)</small><?php endif ?>
                                    </td>
                                    <td data-label="Fulfillment &amp; Machines">
                                        <strong><?=admin_e($row['delivery_method'] ?? 'Pickup')?></strong>
                                        <small class="d-inline text-muted">• <?=admin_e($row['payment_method'] ?? 'Cash')?></small>
                                        <?php if (($row['delivery_method'] ?? '') === 'Delivery' && !empty($row['delivery_address'])): ?><small class="d-block text-muted"><?=admin_e($row['delivery_address'])?></small><?php endif ?>
                                        <?php if (!empty($row['washer_name'])): ?><small class="d-block text-muted">Washer: <?=admin_e($row['washer_name'])?></small><?php endif ?>
                                        <?php if (!empty($row['dryer_name'])): ?><small class="d-block text-muted">Dryer: <?=admin_e($row['dryer_name'])?></small><?php endif ?>
                                        <?php if (!empty($row['queue_lane'])): ?><small class="d-block text-muted">Queue: <?=admin_e($row['queue_lane'])?><?= !empty($row['queue_position']) ? ' #'.(int)$row['queue_position'] : '' ?></small><?php endif ?>
                                    </td>
                                    <td data-label="Weight (kg)">
                                        <?php if ($canConfirmWeight): ?>
                                            <form method="post" action="<?=admin_url('orders/workflow')?>" class="d-inline-flex align-items-center gap-1 flex-nowrap order-weight-form" data-weight-locked="<?=$priceConfirmed ? '1' : '0'?>">
                                                <?=admin_csrf()?>
                                                <input type="hidden" name="order_id" value="<?=$orderId?>">
                                                <input type="hidden" name="workflow_action" value="confirm-weight">
                                                <input type="number" name="weight_load" step="0.01" min="0.01" max="1000" class="form-control form-control-sm order-weight-input" value="<?=admin_e((string)($row['weight_load'] ?? ''))?>" placeholder="kg" <?=$priceConfirmed ? 'readonly' : ''?> required>
                                                <button type="submit" class="service-action edit-customer order-weight-done" <?=$priceConfirmed ? 'hidden' : ''?>>Done</button>
                                                <button type="button" class="service-action order-weight-edit" <?=$priceConfirmed ? '' : 'hidden'?>>Edit</button>
                                            </form>
                                        <?php else: ?>
                                            <strong class="customer-spent"><?= $row['weight_load'] !== null ? admin_e(number_format((float)$row['weight_load'], 2)) . ' kg' : '—' ?></strong>
                                        <?php endif ?>
                                    </td>
                                    <td data-label="Price" class="order-price-cell">
                                        <?php if ($priceConfirmed): ?>
                                            <strong class="customer-spent order-price-amount">₱<?=number_format((float)$row['total_price'], 2)?></strong>
                                            <small class="d-block text-muted order-price-sub"><?=admin_e($initialPriceSub)?></small>
                                        <?php elseif ($estTotal !== null): ?>
                                            <strong class="customer-spent order-price-amount">₱<?=number_format($estTotal, 2)?></strong>
                                            <small class="d-block text-muted order-price-sub"><?=admin_e($initialPriceSub)?></small>
                                        <?php else: ?>
                                            <span class="text-muted order-price-amount">₱0.00</span>
                                            <small class="d-block text-muted order-price-sub">Pending</small>
                                        <?php endif ?>
                                    </td>
                                    <td data-label="Actions">
                                        <?php if ($isClosed): ?>
                                            <span class="text-muted small">Order closed.</span>
                                        <?php else: ?>
                                            <div class="orders-action-group">
                                                <?php if ($nextStage !== null && $row['total_price'] !== null): ?>
                                                    <form method="post" action="<?=admin_url('orders/workflow')?>" class="m-0">
                                                        <?=admin_csrf()?>
                                                        <input type="hidden" name="order_id" value="<?=$orderId?>">
                                                        <input type="hidden" name="workflow_action" value="advance-stage">
                                                        <input type="hidden" name="order_status" value="<?=admin_e($nextStage)?>">
                                                        <button type="submit" class="orders-stage-btn"><?=admin_e($nextButtonLabel)?></button>
                                                    </form>
                                                <?php elseif ($current === 'Pending'): ?>
                                                    <small class="text-muted">Confirm weight first</small>
                                                <?php endif ?>

                                                <?php if ($prevStage !== null): ?>
                                                    <form method="post" action="<?=admin_url('orders/workflow')?>" class="m-0">
                                                        <?=admin_csrf()?>
                                                        <input type="hidden" name="order_id" value="<?=$orderId?>">
                                                        <input type="hidden" name="workflow_action" value="undo-stage">
                                                        <input type="hidden" name="order_status" value="<?=admin_e($prevStage)?>">
                                                        <button type="submit" class="orders-undo-btn" title="Revert to <?=admin_e($prevStage)?>">↺ Undo</button>
                                                    </form>
                                                <?php endif ?>

                                                <?php if ($canCancel): ?>
                                                    <form method="post" action="<?=admin_url('orders/workflow')?>" class="m-0" onsubmit="return confirm('Cancel this order?')">
                                                        <?=admin_csrf()?>
                                                        <input type="hidden" name="order_id" value="<?=$orderId?>">
                                                        <input type="hidden" name="workflow_action" value="advance-stage">
                                                        <input type="hidden" name="order_status" value="Cancelled">
                                                        <button type="submit" class="orders-cancel-btn">Cancel</button>
                                                    </form>
                                                <?php endif ?>
                                            </div>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <style>
            .orders-refined-table {
                table-layout: auto;
                width: 100%;
            }

            .orders-refined-table th,
            .orders-refined-table td {
                vertical-align: middle;
                padding: 13px 9px;
            }

            .orders-refined-table th:last-child,
            .orders-refined-table td:last-child {
                padding-right: 14px;
            }

            .orders-refined-table .order-weight-input {
                width: 58px;
                height: 30px;
                border-radius: 7px;
                font-size: 0.78rem;
                padding: 2px 6px;
            }

            .orders-refined-table .customer-status.is-pending {
                background: #fef9e7;
                color: #b45309;
            }

            .orders-refined-table .customer-status.is-confirmed {
                background: #eff6ff;
                color: #2563eb;
            }

            .orders-refined-table .customer-status.is-processing {
                background: #f3e8ff;
                color: #7e22ce;
            }

            .orders-refined-table .customer-status.is-ready {
                background: #ecfdf5;
                color: #047857;
            }

            .orders-action-group {
                display: flex;
                align-items: center;
                gap: 5px;
                flex-wrap: wrap;
                max-width: 220px;
            }

            .orders-stage-btn,
            .orders-undo-btn,
            .orders-cancel-btn {
                height: 29px;
                padding: 0 8px;
                border-radius: 7px;
                font-size: 0.74rem;
                font-weight: 600;
                line-height: 1;
                white-space: nowrap;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.12s ease;
            }

            .orders-stage-btn {
                border: 1px solid #16a34a;
                background: #16a34a;
                color: #ffffff;
            }

            .orders-stage-btn:hover {
                background: #15803d;
                border-color: #15803d;
            }

            .orders-undo-btn {
                border: 1px solid #cbd5e1;
                background: #ffffff;
                color: #475569;
            }

            .orders-undo-btn:hover {
                background: #f8fafc;
                border-color: #94a3b8;
                color: #0f172a;
            }

            .orders-cancel-btn {
                border: 1px solid #fecaca;
                background: #ffffff;
                color: #dc2626;
            }

            .orders-cancel-btn:hover {
                background: #fef2f2;
                border-color: #f87171;
            }

            @media (max-width: 991.98px) {
                .orders-action-group {
                    flex-wrap: wrap;
                }
            }

            @media (max-width: 767.98px) {
                .orders-refined-table thead {
                    display: none;
                }

                .orders-refined-table tbody tr {
                    display: block;
                    margin: 12px;
                    padding: 6px 14px;
                    border: 1px solid #e2e8f0;
                    border-radius: 12px;
                    background: #ffffff;
                }

                .orders-refined-table tbody td {
                    display: flex;
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 4px;
                    padding: 10px 0;
                    border-bottom: 1px solid #f1f5f9;
                }

                .orders-refined-table tbody td::before {
                    content: attr(data-label);
                    font-size: 0.7rem;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.05em;
                    color: #94a3b8;
                }

                .orders-refined-table tbody td:last-child {
                    border-bottom: none;
                }

                .orders-action-group {
                    width: 100%;
                    max-width: none;
                    flex-wrap: wrap;
                    gap: 8px;
                }
            }
            </style>

            <script>
            (function () {
                const scrollKey = 'lavadera_orders_scroll_y';
                const savedScroll = sessionStorage.getItem(scrollKey);
                if (savedScroll !== null) {
                    sessionStorage.removeItem(scrollKey);
                    requestAnimationFrame(() => {
                        window.scrollTo({
                            top: parseInt(savedScroll, 10) || 0,
                            behavior: 'smooth'
                        });
                    });
                }

                const table = document.querySelector('.orders-refined-table');
                if (!table) return;

                table.querySelectorAll('form').forEach((form) => {
                    form.addEventListener('submit', () => {
                        sessionStorage.setItem(scrollKey, String(window.scrollY));
                    });
                });

                function formatPeso(val) {
                    return '₱' + Number(val || 0).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }

                function computeRowPrice(tr) {
                    const input = tr.querySelector('.order-weight-input');
                    const amountEl = tr.querySelector('.order-price-amount');
                    if (!input || !amountEl) return;

                    const kg = parseFloat(input.value);
                    const unitPrice = parseFloat(tr.dataset.unitPrice || '0');
                    const divisor = Math.max(1, parseInt(tr.dataset.divisor || '1', 10));
                    const addonTotal = parseFloat(tr.dataset.addonTotal || '0');

                    if (!isNaN(kg) && kg > 0) {
                        const units = divisor > 1 ? Math.ceil(kg / divisor) : kg;
                        const total = (units * unitPrice) + addonTotal;
                        amountEl.textContent = formatPeso(total);
                    } else {
                        amountEl.textContent = formatPeso(0);
                    }
                }

                table.querySelectorAll('tbody tr').forEach((tr) => {
                    const input = tr.querySelector('.order-weight-input');
                    const doneBtn = tr.querySelector('.order-weight-done');
                    const editBtn = tr.querySelector('.order-weight-edit');
                    const form = tr.querySelector('.order-weight-form');
                    const subEl = tr.querySelector('.order-price-sub');

                    if (input) {
                        input.addEventListener('input', () => {
                            computeRowPrice(tr);
                            if (subEl && form && form.dataset.weightLocked !== '1') {
                                subEl.textContent = 'Auto-computed';
                                subEl.classList.remove('d-none');
                            }
                        });
                    }

                    if (editBtn && input && doneBtn && form) {
                        editBtn.addEventListener('click', () => {
                            input.readOnly = false;
                            input.focus();
                            doneBtn.hidden = false;
                            editBtn.hidden = true;
                            form.dataset.weightLocked = '0';
                        });
                    }
                });
            })();
            </script>
        <?php endif ?>
</main>