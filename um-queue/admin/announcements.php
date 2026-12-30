<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
handle(function () use ($u) {
    if (post('do') === 'add') {
        need(post('title') !== '' && strlen(post('title')) <= 150 && post('body') !== '' && strlen(post('body')) <= 2000, 'Enter a title and a message.');
        q('INSERT INTO announcements (title,body,created_by) VALUES (?,?,?)', [post('title'),post('body'),$u['id']]);
    } else q('UPDATE announcements SET is_active=1-is_active WHERE id=?', [(int)post('id')]);
    log_activity($u['id'], 'announcement_'.post('do'), post('id'));
});
page_start('Announcements', $u); ?>
<div class="panel"><h1 class="h4">Announcements</h1><?php flash() ?>
<form method="post" class="d-grid gap-2 mb-3"><?= csrf() ?><input class="form-control" name="title" placeholder="Title" maxlength="150" required><textarea class="form-control" name="body" placeholder="Message" maxlength="1000" required></textarea><button class="btn btn-primary" name="do" value="add">Post</button></form>
<?php foreach (q('SELECT * FROM announcements ORDER BY id DESC LIMIT 30') as $r): ?><form method="post" class="d-flex justify-content-between gap-2 mb-2"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><span><?= e($r['title']) ?></span><button class="btn btn-sm btn-outline-secondary" name="do" value="toggle"><?= $r['is_active']?'Hide':'Show' ?></button></form><?php endforeach ?></div>
<?php page_end();
