<?php
require __DIR__ . '/_init.php';
jobdiva_sync_soon();
// ?id= is our own number, ?ref= is the number used by the old website and the candidate portal
$byRef = is_string($_GET['ref'] ?? null);
$st = db()->prepare('SELECT * FROM jobs WHERE active = 1 AND ' . ($byRef ? 'ref' : 'id') . ' = ? LIMIT 1');
$st->execute([$byRef ? mb_substr($_GET['ref'], 0, 20) : (int)($_GET['id'] ?? 0)]);
$job = $st->fetch();
if (!$job) {
    http_response_code(404);
    view('error', ['title' => t('errors.job_title'), 'message' => t('errors.job'), 'jobs' => true]);
    exit;
}
$apply = job_apply_url($job);
$out = preg_match('/^https?:/', $apply) ? ' target="_blank" rel="noopener"' : '';
$more = array_slice(array_filter(jobs_find('', $job['field'], 4), fn($j) => $j['id'] !== $job['id']), 0, 3);
$phone = (string)cfg('site.phone_primary');
view('top', ['title' => $job['title'] . ', ' . $job['place'] . ' | Millennium Group', 'description' => $job['title'] . ' in ' . $job['place'] . '. Job code ' . $job['code'] . '. Apply with Millennium Group.', 'active' => 'jobs', 'path' => '/job.php?id=' . (int)$job['id']]);
?>
<section class="job-head"><div class="container">
  <p><a class="back-link" href="<?= e(url('/jobs.php')) ?>">&larr; <?= e(t('jobs.back')) ?></a></p>
  <h1 class="h1"><?= e($job['title']) ?></h1>
  <p class="job-facts"><span><?= icon('pin') ?><?= e($job['place']) ?></span><span><?= icon('folder') ?><?= e(JOB_FIELDS[$job['field']] ?? '') ?></span><span><?= icon('tag') ?><?= e($job['code']) ?></span></p>
</div></section>
<section class="section section-tight"><div class="container layout-form">
  <div class="prose job-body"><?= job_html($job['body']) ?></div>
  <aside class="side-stack job-side">
    <div class="card"><a class="btn btn-primary btn-block" href="<?= e($apply) ?>"<?= $out ?>><?= e(t('jobs.apply')) ?><?= icon('arrow') ?></a><?php if ($out): ?><p class="muted"><?= e(t('jobs.apply_note')) ?></p><?php endif; ?></div>
    <div class="card"><h2 class="h3"><?= e(t('jobs.question')) ?></h2><p><?= e(t('jobs.question_d', $job['code'])) ?></p>
      <ul class="contact-list mt"><li><?= icon('phone') ?><a href="<?= e(phone_href($phone)) ?>"><?= e($phone) ?></a></li><li><?= icon('mail') ?><a href="mailto:<?= e(cfg('site.email_public')) ?>?subject=<?= e(rawurlencode('Job ' . $job['code'] . ': ' . $job['title'])) ?>"><?= e(cfg('site.email_public')) ?></a></li></ul></div>
  </aside>
</div></section>
<?php if ($more): ?><section class="section bg-panel"><div class="container"><div class="section-head"><h2 class="h2"><?= th('jobs.more', JOB_FIELDS[$job['field']]) ?></h2></div><ul class="job-list"><?php foreach ($more as $j) { echo job_row($j); } ?></ul></div></section><?php endif; ?>
<?php view('bottom'); ?>
