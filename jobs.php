<?php
require __DIR__ . '/_init.php';
jobdiva_sync_soon();
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
$field = is_string($_GET['field'] ?? null) && isset(JOB_FIELDS[$_GET['field']]) ? $_GET['field'] : '';
$jobs = jobs_find($q, $field);
$name = $field !== '' ? JOB_FIELDS[$field] : '';
view('top', ['title' => ($name !== '' ? $name . ' jobs | Millennium Group' : t('meta.jobs_title')), 'description' => $name !== '' ? tl('fields.' . $field)[0] : t('meta.jobs_desc'),
    'active' => 'jobs', 'path' => '/jobs.php' . ($field !== '' ? '?field=' . $field : ''), 'noindex' => $q !== '']);
view('hero', ['heading' => $name !== '' ? '<span class="accent">' . e($name) . '</span>' : th('jobs.title'), 'lead' => $name !== '' ? tl('fields.' . $field)[0] : t('jobs.lead'), 'img' => $field !== '' ? $field : 'jobs',
    'actions' => $field === 'military' ? '<div class="btn-row"><a class="btn btn-primary" href="mailto:' . e(cfg('site.email_heroes')) . '">' . icon('mail') . 'Write to our military team</a></div>' : '']);
?>
<section class="section section-tight" id="results">
  <div class="container">
    <?php view('job-search', ['q' => $q, 'field' => $field]); ?>
    <?php if ($jobs): ?>
    <p class="job-count" role="status"><?= e(count($jobs) === 1 ? t('jobs.count_one') : t('jobs.count_many', count($jobs))) ?></p>
    <ul class="job-list"><?php foreach ($jobs as $j) { echo job_row($j); } ?></ul>
    <?php else: ?>
    <div class="card job-none"><h2 class="h3"><?= e(t('jobs.none_title')) ?></h2><p><?= e(t('jobs.none')) ?></p>
      <div class="btn-row mt"><a class="btn btn-primary" href="<?= e(url('/contact.php?topic=' . ($field === 'military' ? 'military' : 'jobseeker'))) ?>"><?= e(t('jobs.send')) ?></a><a class="btn btn-ghost" href="<?= e(url('/jobs.php')) ?>"><?= e(t('jobs.clear')) ?></a></div></div>
    <?php endif; ?>
  </div>
</section>
<?php view('bottom'); ?>
