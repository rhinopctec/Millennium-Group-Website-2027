<?php
require __DIR__ . '/_init.php';
jobdiva_sync_soon();
$offices = (array)cfg('site.offices', []);
$counts = jobs_count();
$total = array_sum($counts);
$schema = [
    '@context' => 'https://schema.org', '@type' => 'EmploymentAgency', 'name' => 'Millennium Group', 'url' => absolute_url('/'),
    'logo' => absolute_url('/assets/img/android-chrome-512x512.png'), 'description' => t('meta.default'), 'email' => cfg('site.email_public'), 'telephone' => cfg('site.phone_primary'),
    'sameAs' => array_values(array_filter((array)cfg('site.social', []))),
];
view('top', ['title' => t('meta.home_title'), 'description' => t('meta.home_desc'), 'active' => 'home', 'path' => '/',
    'head' => '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>']);
$stats = [[$total, 0], [count(JOB_FIELDS), 1], [count($offices), 2]];
?>
<section class="hero">
  <div class="container millie-hero">
    <div class="millie-copy">
      <h1 class="display"><?= th('home.title') ?></h1>
      <p class="lead"><?= e(t('home.lead')) ?></p>
      <?php view('job-search', ['compact' => true]); ?>
      <p class="hero-hire"><a class="link-arrow" href="<?= e(url('/contact.php?topic=staffing')) ?>"><?= e(t('nav.hire')) ?> <?= icon('arrow') ?></a></p>
    </div>
  </div>
  <div class="millie-art"><img src="<?= e(team_pic('hero')) ?>" alt="<?= e(team_alt('hero')) ?>" width="1200" height="900" fetchpriority="high"><p class="millie-tag"><strong><?= e(tl('home.tag')[0]) ?></strong><?= e(tl('home.tag')[1]) ?></p></div>
</section>

<div class="stat-strip"><div class="container"><?php foreach ($stats as [$num, $i]): ?><div class="stat"><span class="num"><?= (int)$num ?></span> <span class="label"><?= e(tl('home.stats')[$i]) ?></span></div><?php endforeach; ?></div></div>

<section class="section" id="fields">
  <div class="container">
    <div class="section-head reveal"><h2 class="h2"><?= th('home.fields_title') ?></h2><p class="lead"><?= e(t('home.fields_lead')) ?></p></div>
    <div class="field-grid">
      <?php foreach (JOB_FIELDS as $key => $name): $n = $counts[$key] ?? 0; ?>
      <a class="field-tile" href="<?= e(url('/jobs.php?field=' . $key)) ?>"><img src="<?= e(url('/assets/img/fields/' . $key . '.png')) ?>" alt="" width="56" height="56" loading="lazy"><span><strong><?= e($name) ?></strong><small><?= e($n === 0 ? t('home.open_none') : ($n === 1 ? t('home.open_one') : t('home.open_many', $n))) ?></small></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section bg-panel">
  <div class="container">
    <div class="section-head head-row reveal"><h2 class="h2"><?= th('home.jobs_title') ?></h2><a class="link-arrow" href="<?= e(url('/jobs.php')) ?>"><?= e(t('home.jobs_all', $total)) ?> <?= icon('arrow') ?></a></div>
    <ul class="job-list"><?php foreach (jobs_find('', '', 6) as $j) { echo job_row($j); } ?></ul>
  </div>
</section>

<section class="section">
  <div class="container split">
    <div class="reveal">
      <h2 class="h2"><?= th('home.hire_title') ?></h2>
      <p class="lead"><?= e(t('home.hire_lead')) ?></p>
      <ul class="svc-links"><?php foreach (tl('home.hire_types') as [$name, $link, $ic]): ?><li><a href="<?= e(url($link)) ?>"><?= icon($ic) ?><?= e($name) ?></a></li><?php endforeach; ?></ul>
      <a class="btn btn-primary" href="<?= e(url('/services.php')) ?>"><?= e(t('home.hire_cta')) ?></a>
    </div>
    <div class="pic pic-wide reveal"><img src="<?= e(team_pic('hire')) ?>" alt="<?= e(team_alt('hire')) ?>" width="1200" height="900" loading="lazy"></div>
  </div>
</section>

<section class="section-duo">
  <div class="duo duo-vet"><div><h2 class="h2"><?= th('home.vet_title') ?></h2><p><?= e(t('home.vet_lead')) ?></p><a class="btn btn-ghost" href="<?= e(url('/jobs.php?field=military')) ?>"><?= e(t('home.vet_cta')) ?></a></div></div>
  <div class="duo duo-gov"><div><h2 class="h2"><?= e(t('home.gov_title')) ?></h2><p><?= e(t('home.gov_lead')) ?></p><a class="btn btn-primary" href="<?= e(url('/government.php')) ?>"><?= e(t('home.gov_cta')) ?></a></div></div>
</section>
<?php view('bottom'); ?>
