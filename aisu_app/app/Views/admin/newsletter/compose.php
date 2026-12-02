<?php /** @var int $subscriberCount; @var array $errors */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Send update to subscribers</h1>
    <p class="small text-muted-2 mb-0">
      Compose a message and broadcast it to all active newsletter subscribers.
      Currently <strong><?= number_format($subscriberCount) ?></strong> subscriber<?= $subscriberCount === 1 ? '' : 's' ?>.
    </p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/subscribers') ?>"><i class="fa-solid fa-users me-1"></i>Subscribers</a>
</div>

<div class="panel">
  <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>
  <form method="post" action="<?= url('admin/newsletter/send') ?>" data-once>
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label required" for="subject">Subject</label>
      <input class="form-control <?= !empty($errors['subject']) ? 'is-invalid' : '' ?>" type="text" id="subject" name="subject" value="<?= attr(old('subject', '')) ?>" required>
      <?php if (!empty($errors['subject'])): ?><div class="invalid-feedback d-block"><?= e($errors['subject']) ?></div><?php endif; ?>
    </div>
    <div class="mb-3">
      <label class="form-label required" for="body">Message</label>
      <textarea class="form-control <?= !empty($errors['body']) ? 'is-invalid' : '' ?>" id="body" name="body" rows="8" required><?= e((string) old('body', '')) ?></textarea>
      <?php if (!empty($errors['body'])): ?><div class="invalid-feedback d-block"><?= e($errors['body']) ?></div><?php endif; ?>
      <div class="form-text">Plain text; line breaks are preserved. Sent as an HTML e-mail.</div>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-brand" type="submit" <?= $subscriberCount === 0 ? 'disabled' : '' ?>>Send broadcast</button>
      <a class="btn btn-outline-navy" href="<?= url('admin') ?>">Cancel</a>
    </div>
  </form>
</div>