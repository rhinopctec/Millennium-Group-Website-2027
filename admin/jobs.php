<?php
/** Staff: add, change, close and delete job openings. */
require __DIR__ . '/../_init.php';
$admin = require_admin();

$id = (int)($_GET['id'] ?? 0);
$editing = isset($_GET['id']);
$old = ['code' => '', 'ref' => '', 'title' => '', 'place' => '', 'field' => '', 'body' => ''];
$errors = [];

if (is_post()) {
    require_csrf();
    $action = post_text('action', 20);
    $target = (int)($_POST['id'] ?? 0);
    if ($action === 'sync') {
        $s = jobdiva_sync();
        flash($s['error'] === '' ? 'success' : 'error', $s['error'] === '' ? "Jobs updated from JobDiva: {$s['open']} open, {$s['added']} added, {$s['closed']} closed." : $s['error']);
        redirect('/admin/jobs.php');
    }
    $find = db()->prepare('SELECT * FROM jobs WHERE id = ?');
    $find->execute([$target]);
    $job = $find->fetch();
    $synced = $job && jobdiva_on() && $job['ref'] !== '';   // JobDiva decides the text; staff choose the field and can hide it
    if ($action === 'toggle' || ($action === 'delete' && !$synced)) {
        $off = $synced ? 2 : 0;
        db()->prepare($action === 'toggle' ? "UPDATE jobs SET active = CASE WHEN active = 1 THEN $off ELSE 1 END, updated_at = " . sql_now() . ' WHERE id = ?' : 'DELETE FROM jobs WHERE id = ?')->execute([$target]);
        audit($admin['username'], 'job_' . $action, (string)$target);
        flash('success', $action === 'toggle' ? 'Job updated.' : 'Job deleted.');
        redirect('/admin/jobs.php');
    }
    if ($synced) {
        $field = post_choice('field', JOB_FIELDS, $job['field']);
        db()->prepare('UPDATE jobs SET field = ? WHERE id = ?')->execute([$field, $target]);
        audit($admin['username'], 'job_save', (string)$target);
        flash('success', 'Career field saved.');
        redirect('/admin/jobs.php');
    }
    $old = ['code' => post_line('code', 20), 'ref' => post_line('ref', 20), 'title' => post_line('title', 140), 'place' => post_line('place', 120),
            'field' => post_choice('field', JOB_FIELDS, ''), 'body' => post_text('body', 12000)];
    if ($old['title'] === '') $errors['title'] = 'Please enter the job title.';
    if ($old['place'] === '') $errors['place'] = 'Please enter the location.';
    if ($old['field'] === '') $errors['field'] = 'Please choose a career field.';
    if ($old['ref'] !== '' && !ctype_digit($old['ref'])) $errors['ref'] = 'The JobDiva number has digits only.';
    if (mb_strlen($old['body']) < 20) $errors['body'] = 'Please write a description of at least 20 characters.';
    if (!$errors) {
        $values = [$old['code'], $old['ref'], $old['title'], $old['place'], $old['field'], $old['body']];
        if ($target > 0) {
            db()->prepare('UPDATE jobs SET code = ?, ref = ?, title = ?, place = ?, field = ?, body = ?, updated_at = ' . sql_now() . ' WHERE id = ?')->execute([...$values, $target]);
        } else {
            db()->prepare('INSERT INTO jobs (code, ref, title, place, field, body) VALUES (?, ?, ?, ?, ?, ?)')->execute($values);
            $target = (int)db()->lastInsertId();
        }
        audit($admin['username'], 'job_save', (string)$target);
        flash('success', 'Job saved.');
        redirect('/admin/jobs.php');
    }
    $editing = true;
    $id = $target;
} elseif ($id > 0) {
    $q = db()->prepare('SELECT * FROM jobs WHERE id = ?');
    $q->execute([$id]);
    $old = $q->fetch() ?: redirect('/admin/jobs.php');
}
$locked = $editing && $id > 0 && jobdiva_on() && ($old['ref'] ?? '') !== '';

view('admin-top', ['title' => 'Jobs', 'admin' => $admin, 'active' => 'jobs']);
if ($editing): ?>
<p><a class="link-arrow" href="<?= e(url('/admin/jobs.php')) ?>">&larr; All jobs</a></p>
<h1 class="h2 mb"><?= $id > 0 ? 'Edit job' : 'Add a job' ?></h1>
<form class="form-card" method="post" action="<?= e(url('/admin/jobs.php')) ?>" novalidate>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$id ?>">
  <?= form_error_summary($errors) ?>
  <?php if ($locked): ?>
  <p><strong><?= e($old['title']) ?></strong>, <?= e($old['place']) ?>. This job comes from JobDiva: change its text there. Here you can choose the career field.</p>
  <?= field('select', 'field', 'Career field', $old, $errors, ['required' => true, 'options' => JOB_FIELDS]) ?>
  <?php else: ?>
  <div class="form-grid">
    <?= field('text', 'title', 'Job title', $old, $errors, ['required' => true, 'max' => 140, 'class' => 'span-2']) ?>
    <?= field('text', 'place', 'Location', $old, $errors, ['required' => true, 'max' => 120, 'hint' => 'City and state, like Plano, TX']) ?>
    <?= field('select', 'field', 'Career field', $old, $errors, ['required' => true, 'options' => ['' => 'Choose a field'] + JOB_FIELDS]) ?>
    <?= field('text', 'code', 'Job code', $old, $errors, ['max' => 20, 'hint' => 'Like 26-00472. Higher codes are listed first.']) ?>
    <?= field('text', 'ref', 'JobDiva number', $old, $errors, ['max' => 20, 'hint' => 'The number at the end of the job’s portal address. Without it, Apply now opens the contact form.']) ?>
    <?= field('textarea', 'body', 'Description', $old, $errors, ['required' => true, 'max' => 12000, 'rows' => 18, 'class' => 'span-2', 'hint' => 'Start list items with a dash and a space. A short line above a list becomes a heading.']) ?>
  </div>
  <?php endif; ?>
  <div class="form-foot"><button class="btn btn-primary" type="submit">Save job</button></div>
</form>
<?php else: $rows = db()->query('SELECT * FROM jobs ORDER BY CASE WHEN active = 1 THEN 0 ELSE 1 END, code DESC, id DESC')->fetchAll(); ?>
<div class="admin-head"><h1 class="h2">Jobs</h1><a class="btn btn-primary btn-sm" href="<?= e(url('/admin/jobs.php?id=0')) ?>">Add a job</a></div>
<?php $sync = jobdiva_status(); if (jobdiva_on()): ?>
<div class="alert alert-<?= $sync['error'] !== '' ? 'error' : 'info' ?>">
  <p><?= $sync['worked'] ? 'Last updated from JobDiva: ' . e(date('M j, Y g:i a', (int)$sync['worked'])) . '.' : 'Not updated from JobDiva yet.' ?><?= $sync['error'] !== '' ? ' The last try failed: ' . e($sync['error']) : '' ?></p>
  <?php if ($sync['skipped']): ?><p>Not shown, because they have no public posting text in JobDiva: <?= e(implode(', ', $sync['skipped'])) ?>.</p><?php endif; ?>
  <form method="post" action="<?= e(url('/admin/jobs.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="sync"><button class="btn btn-ghost btn-sm" type="submit">Update now</button></form>
</div>
<?php else: ?><div class="alert alert-info">Automatic updates from JobDiva are off. Fill in <code>jobs.jobdiva</code> in app/config.php to turn them on.</div><?php endif; ?>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Code</th><th>Job</th><th>Field</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $j): ?>
<tr><td class="num"><?= e($j['code']) ?></td><td><a href="<?= e(url('/admin/jobs.php?id=' . (int)$j['id'])) ?>"><?= e($j['title']) ?></a><span class="sub"><?= e($j['place']) ?></span></td><td><?= e(JOB_FIELDS[$j['field']] ?? '') ?></td>
<td><span class="badge badge-<?= (int)$j['active'] === 1 ? 'resolved' : 'closed' ?>"><?= ['Closed', 'Open', 'Hidden'][(int)$j['active']] ?? 'Closed' ?></span></td>
<td><div class="btn-row"><?php $jd = jobdiva_on() && $j['ref'] !== '';
foreach (array_filter(['toggle' => $jd && !$j['active'] ? null : [(int)$j['active'] === 1 ? ($jd ? 'Hide' : 'Close') : ($jd ? 'Show' : 'Reopen'), 'btn-ghost', ''], 'delete' => $jd ? null : ['Delete', 'btn-danger', 'Delete this job permanently?']]) as $act => [$label, $style, $confirm]): ?>
<form class="inline-form" method="post" action="<?= e(url('/admin/jobs.php')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$j['id'] ?>"><input type="hidden" name="action" value="<?= $act ?>"><button class="btn <?= $style ?> btn-sm" type="submit"<?= $confirm ? ' data-confirm="' . e($confirm) . '"' : '' ?>><?= $label ?><span class="sr-only"> <?= e($j['title']) ?></span></button></form>
<?php endforeach; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; view('admin-bottom'); ?>
