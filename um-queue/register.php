<?php
require 'includes/bootstrap.php'; require 'includes/layout.php';
$errors = []; $done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $type = post('type'); $no = post('student_no'); $name = post('full_name');
    $email = strtolower(post('email')); $course = post('course');
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!in_array($type, ['old','new','transferee'], true)) $errors[] = 'Choose a student type.';
    if ($type === 'old' && $no === '') $errors[] = 'Old students must enter a student number.';
    if (strlen($no) > 30) $errors[] = 'Student number is too long.';
    if ($name === '' || strlen($name) > 120) $errors[] = 'Enter your full name.';
    if ($course === '' || strlen($course) > 100) $errors[] = 'Enter your course.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors[] = 'Enter a valid email.';
    if (strlen($pass) < 8 || strlen($pass) > 72) $errors[] = 'Password must be 8 to 72 characters.';
    if (!$errors) {
        try { // Both rows are saved together, or neither is.
            db()->beginTransaction();
            q("INSERT INTO users (role,full_name,email,password_hash,status) VALUES ('student',?,?,?,'pending')", [$name,$email,password_hash($pass, PASSWORD_DEFAULT)]);
            q('INSERT INTO students (user_id,student_no,student_type,course) VALUES (?,?,?,?)', [db()->lastInsertId(), $no ?: null, $type, $course]);
            db()->commit(); $done = true;
        } catch (PDOException $ex) {
            db()->rollBack(); $errors[] = 'That email or student number is already registered.';
        }
    }
}
page_start('Register'); ?>
<div class="ticket"><h1 class="h4">Create a student account</h1>
<?php if ($done): ?><div class="alert alert-success">Account sent for approval. You can log in once it is approved.</div><a href="index.php">Back to log in</a>
<?php else: foreach ($errors as $m): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endforeach ?>
<form method="post" class="d-grid gap-2"><?= csrf() ?>
<label>Student type <select class="form-select" name="type">
<?php foreach (['old'=>'Old student','new'=>'New student','transferee'=>'Transferee'] as $k=>$v): ?><option value="<?= $k ?>" <?= post('type')===$k?'selected':'' ?>><?= $v ?></option><?php endforeach ?></select></label>
<?php foreach (['student_no'=>'Student number (old students)','full_name'=>'Full name','course'=>'Course','email'=>'Email'] as $k=>$v): ?>
<label><?= $v ?> <input class="form-control" name="<?= $k ?>" value="<?= e(post($k)) ?>" <?= $k==='student_no'?'':'required' ?>></label>
<?php endforeach ?>
<label>Password <input class="form-control" type="password" name="password" minlength="8" maxlength="72" required></label>
<button class="btn btn-primary">Register</button><a href="index.php">Back to log in</a></form>
<?php endif ?></div>
<?php page_end();
