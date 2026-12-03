<?php
require_once __DIR__.'/../includes/auth.php';
client_require_customer();
$activePage='notifications';
$id=(int)$_SESSION['user_id'];
$db=client_db();
$message='';
$error='';
$rows=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
    client_csrf_check();
    if(($_POST['action']??'')==='read'){
        try{$s=$db->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?');$s->bind_param('i',$id);$s->execute();$message='All notifications marked as read.';}
        catch(Throwable $e){error_log('Notification update failed: '.$e->getMessage());$error='Your notifications could not be updated.';}
    }
}

try{$s=$db->prepare('SELECT notification_id,type,title,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC,notification_id DESC');$s->bind_param('i',$id);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);}
catch(Throwable $e){error_log('Notification list failed: '.$e->getMessage());$error='Notifications are unavailable until the notification tables are installed.';}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Notifications | Lavadera</title>
    <link rel="stylesheet" href="<?=client_e(base_url('assets/css/bootstrap.css'))?>">
    <link rel="stylesheet" href="<?=client_e(base_url('assets/css/global.css'))?>">
    <link rel="stylesheet" href="<?=client_e(base_url('assets/css/account.css'))?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?=client_e(base_url('assets/css/account-pages.css'))?>">
</head>
<body class="account-page customer-app">
    <?php include __DIR__.'/../includes/navbar.php'; ?>
    <main class="container account-utility-main">
        <p class="account-kicker home-eyebrow">YOUR ACCOUNT</p>
        <h1>Notifications</h1>
        <p>All updates about your laundry activity appear here.</p>
        <?php if($message): ?><div class="alert alert-success"><?=client_e($message)?></div><?php endif ?>
        <?php if($error): ?><div class="alert alert-warning"><?=client_e($error)?></div><?php endif ?>
        <section class="account-panel">
            <div class="d-flex justify-content-between align-items-center gap-3">
                <h2 class="h5 mb-0">All notifications</h2>
                <?php if($rows): ?>
                    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="read"><button class="btn btn-outline-secondary btn-sm" type="submit">Mark all as read</button></form>
                <?php endif ?>
            </div>
            <?php if(!$rows): ?>
                <p class="text-body-secondary mt-4 mb-0">You’re all caught up. New updates will appear here.</p>
            <?php else: ?>
                <div class="list-group list-group-flush mt-3">
                    <?php foreach($rows as $row): ?>
                        <article class="list-group-item px-0 <?=$row['is_read']?'':'bg-body-tertiary'?>">
                            <div class="d-flex justify-content-between gap-3"><strong><?=client_e($row['title'])?></strong><time class="small text-body-secondary"><?=client_e(date('M j, Y g:i A',strtotime($row['created_at'])))?></time></div>
                            <p class="mb-0 mt-1"><?=nl2br(client_e($row['message']))?></p>
                        </article>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </section>
    </main>
    <?php include __DIR__.'/../includes/footer.php'; ?>
</body>
</html>
