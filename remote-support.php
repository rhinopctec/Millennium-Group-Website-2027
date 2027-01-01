<?php
require __DIR__ . '/_init.php';
view('top', ['title' => t('meta.remote_title'), 'description' => t('meta.remote_desc'), 'active' => 'helpdesk', 'path' => '/remote-support.php']);
$remote = (string)cfg('site.remote_support_url', '');
$p1 = (string)cfg('site.phone_primary');
view('hero', ['heading' => th('remote.title'), 'lead' => t('remote.lead'), 'img' => 'support',
    'actions' => '<div class="btn-row"><a class="btn btn-primary" href="#downloads">' . icon('remote') . e(t('helpdesk.remote_b')) . '</a><a class="btn btn-ghost" href="' . e(phone_href($p1)) . '">' . icon('phone') . e($p1) . '</a></div>']);
/* Links open each maker's own download page, so clients always get the genuine version. */
$tools = [
    'anydesk'     => ['AnyDesk', 'Windows · macOS · Linux · Android · iOS', 'https://anydesk.com/en/downloads', 'anydesk.com'],
    'anyviewer'   => ['AnyViewer', 'Windows · macOS · Android · iOS', 'https://www.anyviewer.com/download.html', 'anyviewer.com'],
    'ultraviewer' => ['UltraViewer', 'Windows', 'https://www.ultraviewer.net/en/download.html', 'ultraviewer.net'],
    'teamviewer'  => ['TeamViewer QuickSupport', 'Windows · macOS · Linux · Android · iOS', 'https://www.teamviewer.com/downloads', 'teamviewer.com'],
];
?>
<section class="section" id="downloads">
  <div class="container">
    <div class="section-head reveal"><h2 class="h2"><?= th('remote.dl_title') ?></h2><p class="lead"><?= e(t('remote.dl_lead')) ?></p></div>
    <?php if ($remote !== ''): ?>
    <div class="card dl-card dl-featured reveal">
      <span class="dl-badge"><?= icon('remote') ?></span>
      <div class="dl-body"><p class="dl-tag"><?= e(t('remote.recommended')) ?></p><h3><?= e(t('remote.own')) ?></h3><p><?= e(t('remote.own_d')) ?></p></div>
      <a class="btn btn-primary" href="<?= e($remote) ?>" rel="noopener"><?= icon('remote') ?><?= e(t('helpdesk.remote_start')) ?></a>
    </div>
    <?php endif; ?>
    <div class="dl-grid"><?php foreach ($tools as $key => [$name, $os, $href, $site]): ?>
      <article class="card dl-card reveal">
        <span class="dl-badge" aria-hidden="true"><?= e($name[0]) ?></span>
        <div class="dl-body"><h3><?= e($name) ?></h3><p><?= e(t('remote.tools.' . $key)) ?></p><p class="dl-os"><?= e($os) ?></p></div>
        <a class="btn btn-ghost" href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer"><?= e(t('remote.from', $site)) ?></a>
      </article>
    <?php endforeach; ?></div>
    <p class="dl-note"><?= e(t('remote.note')) ?></p>
  </div>
</section>
<section class="section bg-panel">
  <div class="container split">
    <div class="reveal"><h2 class="h2"><?= th('remote.how') ?></h2>
      <ol class="steps"><?php foreach (tl('remote.steps') as $i => [$h, $p]): ?><li class="step"><span class="step-num"><?= $i + 1 ?></span><div><h3><?= e($h) ?></h3><p><?= e($p) ?></p></div></li><?php endforeach; ?></ol>
    </div>
    <div class="card safety-card reveal"><span class="card-icon"><?= icon('shield') ?></span><h3><?= e(t('remote.safe')) ?></h3>
      <ul class="checks"><?php foreach (tl('remote.safe_list') as $s): ?><li><?= icon('check') ?><span><?= e($s) ?></span></li><?php endforeach; ?></ul>
    </div>
  </div>
</section>
<?php view('bottom'); ?>
