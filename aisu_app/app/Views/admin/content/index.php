<?php /** @var array $blocks, $values */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Website Content</h1>
    <p class="small text-muted-2 mb-0">Text blocks shown on the public pages. Blank fields fall back to the built-in copy.</p>
  </div>
</div>
<form method="post" action="<?= url('admin/content') ?>" data-once>
  <?= csrf_field() ?>
  <div class="row g-4">
    <?php foreach ($blocks as $key => [$label, $default]): ?>
      <div class="col-lg-6">
        <div class="panel h-100">
          <label class="form-label" for="content-<?= attr($key) ?>"><?= e($label) ?></label>
          <?php $value = $values[$key] ?? $default; ?>
          <?php if (mb_strlen($default) > 90): ?>
            <textarea class="form-control" id="content-<?= attr($key) ?>" name="<?= attr($key) ?>" rows="4"><?= e($value) ?></textarea>
          <?php else: ?>
            <input class="form-control" id="content-<?= attr($key) ?>" name="<?= attr($key) ?>" value="<?= attr($value) ?>">
          <?php endif; ?>
          <div class="form-text">Default: <?= e(mb_strimwidth($default, 0, 110, '…')) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <button class="btn btn-brand mt-3" type="submit">Save content</button>
</form>
