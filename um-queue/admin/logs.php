<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
$page = max(1, (int)($_GET['page'] ?? 1)); $find = is_string($_GET['find'] ?? null) ? $_GET['find'] : '';
$like = '%'.addcslashes($find, '%_\\').'%';
$rows = q('SELECT l.created_at,u.full_name,l.action,l.detail,l.ip FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id WHERE l.action LIKE ? OR u.full_name LIKE ? ORDER BY l.id DESC LIMIT 51 OFFSET '.(($page-1)*50), [$like,$like])->fetchAll();
page_start('Activity logs', $u); ?>
<div class="panel"><h1 class="h4">Activity logs</h1><form class="d-flex gap-2 mb-2"><input class="form-control" name="find" value="<?= e($find) ?>" placeholder="Search action or name"><button class="btn btn-primary">Search</button></form>
<div class="table-responsive"><table class="table table-sm"><tr><th>Time</th><th>User</th><th>Action</th><th>Detail</th><th>IP</th></tr>
<?php foreach (array_slice($rows,0,50) as $r): ?><tr><?php foreach ($r as $v): ?><td><?= e($v ?? '-') ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<?php if ($page>1): ?><a class="me-3" href="?<?= e(http_build_query(['find'=>$find,'page'=>$page-1])) ?>">Newer</a><?php endif ?><?php if (count($rows)>50): ?><a href="?<?= e(http_build_query(['find'=>$find,'page'=>$page+1])) ?>">Older</a><?php endif ?></div>
<?php page_end();
