<?php
$p1 = (string)cfg('site.phone_primary');
$social = array_filter((array)cfg('site.social', []));
$hours = (string)cfg('site.hours', '');
?>
</main>

<footer class="site-footer">
  <div class="footer-band">
    <div class="band-art"><img src="<?= e(url('/assets/img/team-pointing.webp')) ?>" alt="" width="700" height="640" loading="lazy"></div>
    <div class="container footer-band-inner reveal">
      <div>
        <p class="footer-big"><?= e(t('footer.big')) ?></p>
        <p class="footer-sub"><?= e(t('footer.sub')) ?></p>
      </div>
      <div class="footer-cta-actions">
        <a class="btn btn-primary" href="<?= e(url('/contact.php?topic=staffing')) ?>"><?= e(t('nav.hire')) ?></a>
        <a class="btn btn-ghost" href="<?= e(url('/jobs.php')) ?>"><?= e(t('nav.jobs')) ?></a>
      </div>
    </div>
  </div>

  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(t('nav.home_label')) ?>">
        <img class="brand-logo" src="<?= e(url('/assets/img/millennium-logo.png')) ?>" alt="Millennium Group" width="200" height="45" loading="lazy">
      </a>
      <p class="muted"><?= e(t('footer.about')) ?></p>
      <?php if ($social): ?>
      <h2 class="footer-title"><?= e(t('footer.follow')) ?></h2>
      <ul class="social">
        <?php foreach ($social as $name => $href): ?><li><a href="<?= e($href) ?>" rel="noopener"><?= e($name) ?></a></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <div>
      <h2 class="footer-title"><?= e(t('footer.seekers')) ?></h2>
      <ul class="footer-links">
        <li><a href="<?= e(url('/jobs.php')) ?>"><?= e(t('footer.all_jobs')) ?></a></li>
        <?php foreach (['tech', 'mortgage', 'human'] as $k): ?><li><a href="<?= e(url('/jobs.php?field=' . $k)) ?>"><?= e(JOB_FIELDS[$k]) ?></a></li><?php endforeach; ?>
        <li><a href="<?= e(url('/jobs.php?field=military')) ?>"><?= e(t('footer.vets')) ?></a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer-title"><?= e(t('footer.employers')) ?></h2>
      <ul class="footer-links">
        <?php foreach (['staffing', 'software', 'risk', 'marketing'] as $k): ?><li><a href="<?= e(url('/services.php#' . $k)) ?>"><?= e(tl('services.' . $k)[0]) ?></a></li><?php endforeach; ?>
        <li><a href="<?= e(url('/government.php')) ?>"><?= e(t('nav.government')) ?></a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer-title"><?= e(t('footer.support')) ?></h2>
      <ul class="footer-links">
        <li><a href="<?= e(url('/helpdesk/')) ?>"><?= e(t('nav.helpdesk')) ?></a></li>
        <li><a href="<?= e(url('/support.php')) ?>"><?= e(t('footer.request')) ?></a></li>
        <li><a href="<?= e(url('/helpdesk/status.php')) ?>"><?= e(t('footer.status')) ?></a></li>
        <li><a href="<?= e(url('/remote-support.php')) ?>"><?= e(t('footer.remote')) ?></a></li>
        <li><a href="<?= e(url('/helpdesk/#self-help')) ?>"><?= e(t('footer.guides')) ?></a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer-title"><?= e(t('footer.contact')) ?></h2>
      <ul class="footer-links footer-contact">
        <li><?= icon('phone') ?><a href="<?= e(phone_href($p1)) ?>"><?= e($p1) ?></a></li>
        <li class="footer-email"><?= icon('mail') ?><a href="mailto:<?= e(cfg('site.email_public')) ?>"><?= e(cfg('site.email_public')) ?></a></li>
        <?php if ($hours !== ''): ?><li><?= icon('clock') ?><span><?= e($hours) ?></span></li><?php endif; ?>
      </ul>
    </div>
  </div>

  <div class="container footer-bottom">
    <p>&copy; <?= date('Y') ?> Millennium Group. <?= e(t('footer.rights')) ?></p>
    <p><a href="<?= e(url('/about.php')) ?>"><?= e(t('nav.about')) ?></a> &middot; <a href="<?= e(url('/privacy.php')) ?>"><?= e(t('footer.privacy')) ?></a></p>
  </div>
</footer>

<nav class="call-bar" aria-label="<?= e(t('footer.contact')) ?>">
  <a class="call-bar-call" href="<?= e(phone_href($p1)) ?>"><?= icon('phone') ?><?= e(t('ui.call')) ?></a>
  <a href="<?= e(url('/jobs.php')) ?>"><?= icon('search') ?><?= e(t('nav.jobs')) ?></a>
</nav>
<?php view('chat'); ?>
</body>
</html>
