<?php
require __DIR__ . '/_init.php';
$c = (array)cfg('site.dir', []);
view('top', ['title' => t('meta.government_title'), 'description' => t('meta.government_desc'), 'active' => 'government', 'path' => '/government.php']);
view('hero', ['heading' => th('government.title'), 'lead' => t('government.lead'), 'img' => 'government',
    'actions' => '<div class="btn-row"><a class="btn btn-primary" href="' . e($c['links'][0] ?? '') . '" target="_blank" rel="noopener">' . e(t('government.cta')) . '</a></div>']);
?>
<section class="section"><div class="container split gov">
  <div><h2 class="h2"><?= th('government.what_title') ?></h2><?php foreach (tl('government.what') as $p): ?><p class="lead"><?= e($p) ?></p><?php endforeach; ?></div>
  <div class="gov-number"><span><?= e(t('government.number')) ?></span><strong><?= e($c['contract'] ?? '') ?></strong></div>
</div></section>
<section class="section bg-panel"><div class="container layout-form">
  <div><h2 class="h2 mb"><?= th('government.docs') ?></h2>
    <ul class="doc-list"><?php foreach (tl('government.doc') as $i => [$name, $kind]): if (empty($c['links'][$i])) { continue; } ?><li><a href="<?= e($c['links'][$i]) ?>" target="_blank" rel="noopener"><strong><?= e($name) ?></strong><span><?= e($kind) ?></span><?= icon('arrow') ?></a></li><?php endforeach; ?></ul></div>
  <aside class="card"><h2 class="h3"><?= e(t('government.who')) ?></h2><p><?= e(t('government.who_d')) ?></p>
    <ul class="contact-list mt"><li><?= icon('user') ?><strong><?= e($c['name'] ?? '') ?></strong></li><li><?= icon('phone') ?><a href="<?= e(phone_href($c['phone'] ?? '')) ?>"><?= e($c['phone'] ?? '') ?></a></li><li><?= icon('mail') ?><a href="mailto:<?= e($c['email'] ?? '') ?>"><?= e($c['email'] ?? '') ?></a></li></ul></aside>
</div></section>
<?php view('bottom'); ?>
