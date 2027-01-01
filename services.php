<?php
require __DIR__ . '/_init.php';
view('top', ['title' => t('meta.services_title'), 'description' => t('meta.services_desc'), 'active' => 'services', 'path' => '/services.php']);
view('hero', ['heading' => th('services.title'), 'lead' => t('services.lead'), 'img' => 'services',
    'actions' => '<div class="btn-row"><a class="btn btn-primary" href="' . e(url('/contact.php?topic=staffing')) . '">' . e(t('nav.hire')) . '</a></div>']);
$icons = ['staffing' => 'user', 'software' => 'monitor', 'risk' => 'shield', 'marketing' => 'gauge'];
?>
<section class="section"><div class="container svc-list">
<?php foreach ($icons as $key => $ic): [$name, $short, $points, $cta] = tl('services.' . $key); ?>
  <article class="svc" id="<?= e($key) ?>">
    <div><span class="svc-icon"><?= icon($ic) ?></span><h2 class="h2"><?= e($name) ?></h2></div>
    <div><p class="lead"><?= e($short) ?></p><ul class="checks"><?php foreach ($points as $c): ?><li><?= icon('check') ?><span><?= e($c) ?></span></li><?php endforeach; ?></ul>
      <?php if ($key === 'staffing'): ?><div class="ways"><?php foreach (tl('services.ways') as [$h, $d]): ?><div><h3 class="h3"><?= e($h) ?></h3><p><?= e($d) ?></p></div><?php endforeach; ?></div><?php endif; ?>
      <p class="mt"><a class="link-arrow" href="<?= e(url('/contact.php?topic=' . $key)) ?>"><?= e($cta) ?> <?= icon('arrow') ?></a></p></div>
  </article>
<?php endforeach; ?>
</div></section>
<section class="section-duo one"><div class="duo duo-gov"><div><h2 class="h2"><?= e(t('home.gov_title')) ?></h2><p><?= e(t('home.gov_lead')) ?></p><a class="btn btn-primary" href="<?= e(url('/government.php')) ?>"><?= e(t('home.gov_cta')) ?></a></div></div></section>
<?php view('bottom'); ?>
