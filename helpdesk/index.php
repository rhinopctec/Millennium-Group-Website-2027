<?php
require __DIR__ . '/../_init.php';
view('top', ['title' => t('meta.helpdesk_title'), 'description' => t('meta.helpdesk_desc'), 'active' => 'helpdesk', 'path' => '/helpdesk/']);
view('hero', ['heading' => th('helpdesk.title'), 'lead' => t('helpdesk.lead'), 'img' => 'support']);
$remote = (string)cfg('site.remote_support_url', '');
$cards = [
    ['ticket', 'open', url('/support.php'), 'btn-primary', t('helpdesk.open_b')],
    ['search', 'status', url('/helpdesk/status.php'), 'btn-ghost', t('helpdesk.status_b')],
    ['remote', 'remote', $remote !== '' ? $remote : url('/remote-support.php'), 'btn-ghost', $remote !== '' ? t('helpdesk.remote_start') : t('helpdesk.remote_b')],
];
?>
<section class="section-tight">
  <div class="container portal-grid"><?php foreach ($cards as [$ic, $key, $href, $style, $button]): ?>
    <div class="card portal-card reveal"><span class="card-icon"><?= icon($ic) ?></span><h2 class="h3"><?= e(t("helpdesk.{$key}_t")) ?></h2><p><?= e(t("helpdesk.{$key}_d")) ?></p><a class="btn <?= e($style) ?>" href="<?= e($href) ?>"><?= e($button) ?></a></div>
  <?php endforeach; ?></div>
</section>
<section class="section" id="self-help">
  <div class="container narrow">
    <div class="section-head reveal"><h2 class="h2"><?= th('helpdesk.faq_title') ?></h2><p class="lead"><?= e(t('helpdesk.faq_lead')) ?></p></div>
    <div class="faq-tools"><label class="faq-search"><span class="sr-only"><?= e(t('helpdesk.faq_label')) ?></span><?= icon('search') ?><input type="search" id="faq-search" placeholder="<?= e(t('helpdesk.faq_search')) ?>"></label></div>
    <div class="faq">
      <?php foreach (tl('helpdesk.faq') as [$q, $steps]): ?>
      <details><summary><?= e($q) ?></summary><div class="faq-body"><ol><?php foreach ($steps as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol></div></details>
      <?php endforeach; ?>
      <p class="faq-empty"><a href="<?= e(url('/support.php')) ?>"><?= e(t('helpdesk.faq_empty')) ?></a></p>
    </div>
  </div>
</section>
<?php view('bottom'); ?>
