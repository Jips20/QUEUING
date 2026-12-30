<?php
require 'includes/bootstrap.php'; require 'includes/layout.php';
if (isset($_SESSION['uid'])) go('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(post('email'));
    // Lock an email for 15 minutes after 5 failed tries.
    $fails = q("SELECT COUNT(*) FROM activity_logs WHERE action='login_failed' AND detail=? AND created_at > NOW() - INTERVAL 15 MINUTE", [$email])->fetchColumn();
    $u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
    if ($fails >= 5) $error = 'Too many failed tries. Wait 15 minutes.';
    elseif (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        log_activity(null, 'login_failed', substr($email, 0, 190)); $error = 'Wrong email or password.';
    } elseif ($u['status'] !== 'active') $error = 'Your account is '.$u['status'].'. Please see the Enrollment Office.';
    else {
        session_regenerate_id(true); $_SESSION['uid'] = $u['id'];
        log_activity($u['id'], 'login'); go('dashboard.php');
    }
}
page_start('Log in'); ?>
<div class="ticket"><h1 class="h4">Log in</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif ?>
<form method="post"><?= csrf() ?>
<label class="form-label">Email <input class="form-control" type="email" name="email" required></label><br>
<label class="form-label">Password <input class="form-control" type="password" name="password" required></label><br>
<button class="btn btn-primary">Log in</button> <a class="btn btn-link" href="register.php">Create a student account</a>
</form></div>
<?php page_end();
