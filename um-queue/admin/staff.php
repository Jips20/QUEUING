<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
handle(function () use ($u) {
    if (post('do') === 'add') {
        db()->beginTransaction();
        q('INSERT INTO staff (user_id,office_id) VALUES (?,?)', [new_user('staff'), (int)post('office')]);
        db()->commit();
    } elseif (post('do') === 'move') q('UPDATE staff SET office_id=? WHERE user_id=?', [(int)post('office'), (int)post('id')]);
    else account_action('staff');
    log_activity($u['id'], 'staff_'.post('do'), post('id'));
});
$offices = q('SELECT id,name FROM offices ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
page_start('Staff', $u); ?>
<div class="panel"><h1 class="h4">Staff accounts</h1><?php flash() ?>
<form method="post" class="row g-2 mb-3"><?= csrf() ?>
<div class="col-md"><input class="form-control" name="full_name" placeholder="Full name" required></div>
<div class="col-md"><input class="form-control" type="email" name="email" placeholder="Email" required></div>
<div class="col-md"><input class="form-control" type="password" name="password" placeholder="Temporary password" minlength="8" required></div>
<div class="col-md"><select class="form-select" name="office"><?= options($offices) ?></select></div>
<div class="col-auto"><button class="btn btn-primary" name="do" value="add">Add staff</button></div></form>
<div class="table-responsive"><table class="table"><tr><th>Name</th><th>Office</th><th>Status</th><th>Account</th></tr>
<?php foreach (q('SELECT u.id,u.full_name,u.email,u.status,s.office_id FROM users u JOIN staff s ON s.user_id=u.id ORDER BY u.full_name') as $r): ?>
<tr><td><?= e($r['full_name']) ?><br><small><?= e($r['email']) ?></small></td>
<td><form method="post" class="d-flex gap-1"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><select class="form-select form-select-sm" name="office"><?= options($offices, $r['office_id']) ?></select><button class="btn btn-sm btn-outline-primary" name="do" value="move">Save</button></form></td>
<td><?= e($r['status']) ?></td><td><?= account_buttons($r) ?></td></tr>
<?php endforeach ?></table></div></div>
<?php page_end();
