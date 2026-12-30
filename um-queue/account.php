<?php
require 'includes/bootstrap.php'; require 'includes/layout.php';
$u = require_role('student','staff','admin');
handle(function () use ($u) {
    $new = $_POST['new'] ?? '';
    need(password_verify($_POST['current'] ?? '', $u['password_hash']), 'Your current password is wrong.');
    need(strlen($new) >= 8 && strlen($new) <= 72 && $new === ($_POST['again'] ?? ''), 'New passwords must match and be 8 to 72 characters.');
    q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
    session_regenerate_id(true); log_activity($u['id'], 'password_changed'); return 'Password changed.';
});
page_start('Change password', $u); ?>
<div class="ticket"><h1 class="h4">Change password</h1><?php flash() ?>
<form method="post" class="d-grid gap-2"><?= csrf() ?>
<?php foreach (['current'=>'Current password','new'=>'New password','again'=>'Repeat new password'] as $k=>$v): ?><label><?= $v ?> <input class="form-control" type="password" name="<?= $k ?>" required></label><?php endforeach ?>
<button class="btn btn-primary">Change password</button><a href="dashboard.php">Back</a></form></div>
<?php page_end();
