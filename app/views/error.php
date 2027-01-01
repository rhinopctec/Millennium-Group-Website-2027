<?php view('top', ['title' => ($title ?? t('errors.generic_title')) . ' | Millennium Group', 'noindex' => true]); ?>
<section class="section">
  <div class="container narrow center">
    <img class="error-art" src="<?= e(team_pic('thinking')) ?>" alt="" width="520" height="520">
    <h1 class="h1"><?= e($title ?? t('errors.generic_title')) ?></h1>
    <p class="lead"><?= e($message ?? t('errors.generic', (string)cfg('site.phone_primary'))) ?></p>
    <p class="btn-row center">
      <a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('ui.back_home')) ?></a>
      <a class="btn btn-ghost" href="<?= e(url('/jobs.php')) ?>"><?= e(t('nav.jobs')) ?></a>
    </p>
  </div>
</section>
<?php view('bottom'); ?>
