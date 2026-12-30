<?php
function page_start(string $title, ?array $user = null): void { $b = base(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | UM Queuing System</title>
<link href="<?= $b ?>assets/vendor/bootstrap.min.css" rel="stylesheet">
<link href="<?= $b ?>assets/css/style.css" rel="stylesheet">
</head><body>
<header class="top"><strong>The University of Manila Queuing System</strong>
<?php if ($user): ?><form method="post" action="<?= $b ?>logout.php"><?= csrf() ?>
<span><?= e($user['full_name']) ?></span> <button class="btn btn-sm btn-light">Log out</button></form><?php endif ?>
</header>
<?php if ($user): ?><nav class="bg-white border-bottom px-3 py-2 d-flex flex-wrap gap-3">
<?php if ($user['role']==='admin') foreach (['overview'=>'Overview','approvals'=>'Approvals','students'=>'Students','staff'=>'Staff','setup'=>'Offices and windows','workflow'=>'Workflow','schedules'=>'School year','services'=>'Services','priority'=>'Priority','announcements'=>'Announcements','reports'=>'Reports','logs'=>'Logs','settings'=>'Settings'] as $p=>$t): ?><a href="<?= $b ?>admin/<?= $p ?>.php"><?= $t ?></a><?php endforeach ?>
<?php if ($user['role']!=='student'): ?><a href="<?= $b ?>queue.php">Queue</a> <a href="<?= $b ?>monitor.php">Monitor</a> <a href="<?= $b ?>kiosk.php">Kiosk</a><?php endif ?>
<?php if ($user['role']==='student'): ?><a href="<?= $b ?>priority.php">Priority lane</a><?php endif ?>
<a href="<?= $b ?>account.php">Change password</a></nav><?php endif ?>
<main class="container py-4">
<?php }
function page_end(): void { echo '</main></body></html>'; }
function flash(?string $m = null): void {
    if ($m !== null) { $_SESSION['flash'] = $m; return; }
    if (!empty($_SESSION['flash'])) { echo '<div class="alert alert-info">'.e($_SESSION['flash']).'</div>'; unset($_SESSION['flash']); }
}
// Runs a form action, shows the result, then reloads so a refresh cannot resubmit it.
function handle(callable $fn): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    check_csrf();
    try { flash($fn() ?? 'Saved.'); }
    catch (InvalidArgumentException $ex) { if (db()->inTransaction()) db()->rollBack(); flash($ex->getMessage()); }
    catch (PDOException $ex) { if (db()->inTransaction()) db()->rollBack(); error_log($ex->getMessage()); flash('Not saved: it is a duplicate, or other records still use it.'); }
    go($_SERVER['REQUEST_URI']);
}
function need(bool $ok, string $msg): void { if (!$ok) throw new InvalidArgumentException($msg); }
function options(array $rows, $selected = null): string {
    $h = ''; foreach ($rows as $k => $v) $h .= '<option value="'.e($k).'"'.((string)$k === (string)$selected ? ' selected' : '').'>'.e($v).'</option>'; return $h;
}
function new_user(string $role): int {
    $name = post('full_name'); $email = strtolower(post('email')); $pw = $_POST['password'] ?? '';
    need($name !== '' && strlen($name) <= 120 && strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL), 'Enter a valid name and email.');
    need(strlen($pw) >= 8 && strlen($pw) <= 72, 'Password must be 8 to 72 characters.');
    q("INSERT INTO users (role,full_name,email,password_hash,status) VALUES (?,?,?,?,'active')", [$role,$name,$email,password_hash($pw, PASSWORD_DEFAULT)]);
    return (int)db()->lastInsertId();
}
// Enable/disable and password reset, limited to one role.
function account_action(string $role): ?string {
    $id = (int)post('id');
    if (post('do') === 'toggle') q("UPDATE users SET status=IF(status='active','disabled','active') WHERE id=? AND role=? AND status IN ('active','disabled')", [$id,$role]);
    if (post('do') === 'reset') {
        $pw = $_POST['password'] ?? ''; need(strlen($pw) >= 8 && strlen($pw) <= 72, 'Password must be 8 to 72 characters.');
        q('UPDATE users SET password_hash=? WHERE id=? AND role=?', [password_hash($pw, PASSWORD_DEFAULT),$id,$role]);
    }
    return null;
}
function account_buttons(array $r): string {
    $h = '<form method="post" class="d-flex gap-1">'.csrf().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input class="form-control form-control-sm" type="password" name="password" placeholder="New password" autocomplete="new-password"><button class="btn btn-sm btn-outline-primary text-nowrap" name="do" value="reset">Reset password</button>';
    if (in_array($r['status'], ['active','disabled'], true)) $h .= '<button class="btn btn-sm btn-outline-danger" name="do" value="toggle">'.($r['status'] === 'active' ? 'Disable' : 'Enable').'</button>';
    return $h.'</form>';
}
function announcements(): void {
    foreach (q('SELECT title,body FROM announcements WHERE is_active=1 ORDER BY id DESC LIMIT 3') as $a) echo '<div class="alert alert-warning"><b>'.e($a['title']).'</b><br>'.nl2br(e($a['body'])).'</div>';
}
