<?php
$activePage=$activePage??'';
$orderCount=0;
$unreadNotificationCount=0;
if(($_SESSION['role']??'')==='customer'&&!empty($_SESSION['user_id'])){
    $userId=(int)$_SESSION['user_id'];
    try{$s=client_db()->prepare('SELECT COUNT(*) AS total FROM laundry_orders WHERE user_id=?');$s->bind_param('i',$userId);$s->execute();$orderCount=(int)$s->get_result()->fetch_assoc()['total'];}catch(Throwable $e){error_log('Customer order count failed: '.$e->getMessage());}
    try{$s=client_db()->prepare('SELECT COUNT(*) AS total FROM notifications WHERE user_id=? AND is_read=0');$s->bind_param('i',$userId);$s->execute();$unreadNotificationCount=(int)$s->get_result()->fetch_assoc()['total'];}catch(Throwable $e){error_log('Customer notification count failed: '.$e->getMessage());}
}
?>
<header class="customer-topbar"><div class="navbar container customer-navbar">
    <a class="customer-brand" href="<?= client_e(site_url('account')) ?>"><img src="<?= client_e(base_url('img/logo.jpg')) ?>" alt="" class="customer-brand-logo"><span>Lavadera<span class="customer-brand-period">.</span></span></a>
    <div class="customer-nav-actions">
        <nav class="customer-nav-links" aria-label="Customer navigation">
            <a class="<?= $activePage==='machines'?'is-current':'' ?>" href="<?= client_e(site_url('account')) ?>">Machines</a>
            <a class="<?= $activePage==='orders'?'is-current':'' ?>" href="<?= client_e(site_url('account/orders')) ?>">My orders <span class="customer-nav-count" aria-label="<?= $orderCount ?> orders"><?= $orderCount ?></span></a>
        </nav>
        <a class="customer-notification-link <?= $activePage==='notifications'?'is-current':'' ?>" href="<?= client_e(site_url('account/notifications')) ?>" aria-label="Notifications<?= $unreadNotificationCount>0?', '.$unreadNotificationCount.' unread':'' ?>" title="Notifications">
            <i class="bi bi-bell" aria-hidden="true"></i><?php if($unreadNotificationCount>0): ?><span class="customer-nav-count" aria-label="<?= $unreadNotificationCount ?> unread notifications"><?= $unreadNotificationCount ?></span><?php endif ?>
        </a>
        <a class="customer-user <?= $activePage==='profile'?'is-current':'' ?>" href="<?= client_e(site_url('account/profile')) ?>"><i class="bi bi-person-circle" aria-hidden="true"></i><span><?= client_e($_SESSION['full_name']??'Customer') ?></span></a>
        <a class="customer-signout" href="<?= client_e(site_url('logout')) ?>">Sign out <i class="bi bi-box-arrow-right" aria-hidden="true"></i></a>
    </div>
</div></header>
