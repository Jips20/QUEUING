<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
handle(function () use ($u) {
    $do = post('do'); $name = post('name'); $id = (int)post('id');
    if ($do !== 'toggle') need($name !== '' && strlen($name) <= 60, 'Enter a name of up to 60 characters.');
    if ($do === 'office') q('INSERT INTO offices (name) VALUES (?)', [$name]);
    if ($do === 'rename_office') q('UPDATE offices SET name=? WHERE id=?', [$name,$id]);
    if ($do === 'window') q('INSERT INTO service_windows (office_id,name) VALUES (?,?)', [(int)post('office'),$name]);
    if ($do === 'rename_window') q('UPDATE service_windows SET name=? WHERE id=?', [$name,$id]);
    if ($do === 'toggle') q('UPDATE service_windows SET is_active=1-is_active WHERE id=?', [$id]);
    log_activity($u['id'], "setup_$do", (string)$id);
});
$offices = q('SELECT id,name FROM offices ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
function edit_row(string $do, int $id, string $name, ?int $active = null): void { ?>
<form method="post" class="d-flex gap-2 mb-2"><?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input class="form-control" name="name" value="<?= e($name) ?>" maxlength="60"><button class="btn btn-outline-primary" name="do" value="<?= $do ?>">Rename</button>
<?php if ($active !== null): ?><button class="btn btn-outline-secondary" name="do" value="toggle"><?= $active ? 'Deactivate' : 'Activate' ?></button><?php endif ?></form>
<?php }
page_start('Offices and windows', $u); ?>
<div class="panel"><h1 class="h4">Offices and windows</h1><?php flash() ?>
<?php foreach ($offices as $oid=>$office): ?><h2 class="h6 mt-3">Office</h2><?php edit_row('rename_office', $oid, $office) ?>
<div class="ms-4"><?php foreach (q('SELECT * FROM service_windows WHERE office_id=? ORDER BY name', [$oid]) as $w) edit_row('rename_window', $w['id'], $w['name'], $w['is_active']) ?></div><?php endforeach ?>
<hr><form method="post" class="d-flex gap-2 mb-2"><?= csrf() ?><input class="form-control" name="name" placeholder="New window name" maxlength="60"><select class="form-select" name="office"><?= options($offices) ?></select><button class="btn btn-primary" name="do" value="window">Add window</button></form>
<form method="post" class="d-flex gap-2"><?= csrf() ?><input class="form-control" name="name" placeholder="New office name" maxlength="60"><button class="btn btn-primary" name="do" value="office">Add office</button></form></div>
<?php page_end();
