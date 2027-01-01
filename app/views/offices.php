<div class="office-grid"><?php foreach ((array)cfg('site.offices', []) as $o): ?>
  <div class="card"><h3><?= e($o['city']) ?></h3><p><?= nl2br(e($o['address'])) ?></p><p class="mt"><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode(str_replace("\n", ', ', $o['address']))) ?>" target="_blank" rel="noopener"><?= e(t('contact.map')) ?><span class="sr-only">: <?= e($o['city']) ?></span></a></p></div>
<?php endforeach; ?></div>
