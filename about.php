<?php
require __DIR__ . '/_init.php';
view('top', ['title' => t('meta.about_title'), 'description' => t('meta.about_desc'), 'active' => 'about', 'path' => '/about.php']);
view('hero', ['heading' => th('about.title'), 'lead' => t('about.lead'), 'img' => 'about']);
?>
<section class="section"><div class="container"><div class="section-head reveal"><h2 class="h2"><?= th('about.why_title') ?></h2></div>
  <div class="grid-3 why-plain"><?php foreach (tl('about.why') as [$h, $p]): ?><div class="reveal"><h3 class="h3"><?= e($h) ?></h3><p><?= e($p) ?></p></div><?php endforeach; ?></div></div></section>
<section class="section bg-panel" id="offices"><div class="container"><div class="section-head reveal"><h2 class="h2"><?= th('about.offices_title') ?></h2></div><?php view('offices'); ?></div></section>
<section class="section" id="millie"><div class="container split">
  <div class="reveal"><h2 class="h2"><?= th('millie.title') ?></h2><p class="lead"><?= e(t('millie.text')) ?></p></div>
  <div class="pic reveal"><img src="<?= e(team_pic('millie')) ?>" alt="<?= e(team_alt('millie')) ?>" width="800" height="1000" loading="lazy"></div></div></section>
<?php view('bottom'); ?>
