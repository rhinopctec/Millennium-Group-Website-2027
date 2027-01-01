<?php /** Inner page banner. Variables: $heading (HTML from th()), $lead, $img (picture name), $actions (HTML), $tag (true shows Millie's name tag; only with a picture of her) */ ?>
<section class="page-hero">
  <div class="container millie-hero">
    <div class="millie-copy">
      <h1 class="h1"><?= $heading ?></h1>
      <p class="lead"><?= e($lead) ?></p>
      <?= $actions ?? '' ?>
    </div>
  </div>
  <div class="millie-art"><img src="<?= e(team_pic($img)) ?>" alt="<?= e(team_alt($img)) ?>" width="1200" height="900"><?php if (!empty($tag)): ?><p class="millie-tag"><strong><?= e(t('millie.hi')) ?></strong><?= e(t('millie.role')) ?></p><?php endif; ?></div>
</section>
