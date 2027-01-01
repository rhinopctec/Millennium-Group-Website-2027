<?php /** Job search form. Variables: $q, $field, $compact (true on the home page: one line, without the field list) */ ?>
<form class="job-search<?= empty($compact) ? '' : ' is-compact' ?>" action="<?= e(url('/jobs.php')) ?>" method="get" role="search">
  <div class="field"><label for="job-q"><?= e(t('jobs.q')) ?></label><input type="search" id="job-q" name="q" maxlength="80" value="<?= e($q ?? '') ?>" placeholder="<?= e(t('jobs.q_ph')) ?>"></div>
  <?php if (empty($compact)): ?>
  <div class="field"><label for="job-field"><?= e(t('jobs.field')) ?></label><select id="job-field" name="field"><option value=""><?= e(t('jobs.all')) ?></option><?php foreach (JOB_FIELDS as $key => $name): ?><option value="<?= e($key) ?>"<?= ($field ?? '') === $key ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  <button class="btn btn-primary" type="submit"><?= icon('search') ?><?= e(t('jobs.search')) ?></button>
</form>
