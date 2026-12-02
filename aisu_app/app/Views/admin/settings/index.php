<?php /** @var array $groups, $values */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Settings</h1>
    <p class="small text-muted-2 mb-0">Organisation details, fees and certificate signatory. Changes are audited.</p>
  </div>
</div>
<form method="post" action="<?= url('admin/settings') ?>" enctype="multipart/form-data" data-once>
  <?= csrf_field() ?>
  <div class="row g-4">
    <?php foreach ($groups as $groupKey => $group): ?>
      <div class="col-lg-6">
        <div class="panel h-100">
          <div class="panel-head"><h2><?= e($group['label']) ?></h2></div>
          <?php foreach ($group['fields'] as $key => [$label, $type]): ?>
            <div class="mb-3">
              <label class="form-label" for="setting-<?= attr(str_replace('.', '-', $key)) ?>"><?= e($label) ?></label>
              <?php if ($type === 'image'): ?>
                <?php if (!empty($values[$key])): ?>
                  <div class="mb-2"><img src="<?= upload_url((string) $values[$key]) ?>" alt="Current logo" height="56" style="border-radius:8px;object-fit:contain;background:#fff;border:1px solid var(--aisu-border);padding:4px"></div>
                <?php endif; ?>
                <input class="form-control" type="file" id="setting-<?= attr(str_replace('.', '-', $key)) ?>" name="<?= attr($key) ?>" accept=".jpg,.jpeg,.png,.webp">
                <div class="form-text">JPG, PNG or WebP up to 2 MB.<?= !empty($values[$key]) ? ' Leave empty to keep the current logo.' : '' ?></div>
                <?php if (!empty($values[$key])): ?>
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" value="1" id="remove-<?= attr(str_replace('.', '-', $key)) ?>" name="remove_<?= attr(str_replace('.', '_', $key)) ?>">
                    <label class="form-check-label small" for="remove-<?= attr(str_replace('.', '-', $key)) ?>">Remove current logo</label>
                  </div>
                <?php endif; ?>
              <?php elseif ($type === 'textarea'): ?>
                <textarea class="form-control" id="setting-<?= attr(str_replace('.', '-', $key)) ?>" name="<?= attr($key) ?>" rows="2"><?= e((string) ($values[$key] ?? '')) ?></textarea>
              <?php elseif ($type === 'password'): ?>
                <input class="form-control" type="password" id="setting-<?= attr(str_replace('.', '-', $key)) ?>" name="<?= attr($key) ?>" value="" autocomplete="new-password" placeholder="<?= (string) ($values[$key] ?? '') !== '' ? 'Saved — leave blank to keep' : 'Not set' ?>">
              <?php else: ?>
                <input class="form-control" type="<?= attr($type) ?>" id="setting-<?= attr(str_replace('.', '-', $key)) ?>" name="<?= attr($key) ?>" value="<?= attr((string) ($values[$key] ?? '')) ?>">
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="d-flex gap-2 mt-3">
    <button class="btn btn-brand" type="submit">Save settings</button>
  </div>
</form>
<div class="panel mt-4">
  <h2 class="h6">Security notes</h2>
  <ul class="small text-muted-2 mb-0">
    <li>Database credentials belong in <span class="mono">aisu_app/config/config.local.php</span>, outside version control.</li>
    <li>SMTP credentials belong in the same local config file; mail falls back to a log file when SMTP is not configured.</li>
    <li>Account passwords are hashed with PHP's password API. AISU never e-mails a password.</li>
    <li>Razorpay secrets are stored in the database (not in code) and are never rendered back on this page. Test keys start with <span class="mono">rzp_test_</span>; live keys with <span class="mono">rzp_live_</span>.</li>
    <li>Razorpay webhook URL: <span class="mono"><?= e(url('webhooks/razorpay')) ?></span> — enable the <em>payment.captured</em> and <em>payment.failed</em> events.</li>
  </ul>
</div>
