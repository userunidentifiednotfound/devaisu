<?php /** @var array $errors, $history; @var array|null $result */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Status</span>
    <h1>Track a Complaint</h1>
    <p>Enter the reference number and the e-mail address used when filing the complaint.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('complaints') ?>">Complaints</a><span>/</span><span>Track</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <div class="col-lg-6">
        <form class="form-card" method="post" action="<?= url('complaints/track') ?>" data-once>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label required" for="reference">Reference number</label>
            <input class="form-control <?= isset($errors['reference']) ? 'is-invalid' : '' ?>" id="reference" name="reference" value="<?= attr(old('reference')) ?>" placeholder="AISU-XXXXXX" required>
            <?php if (isset($errors['reference'])): ?><div class="invalid-feedback"><?= e($errors['reference']) ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label class="form-label required" for="email">E-mail used when filing</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
          </div>
          <button class="btn btn-brand w-100" type="submit">Check status</button>
          <p class="small text-muted-2 mt-3 mb-0">Anonymous complaints cannot be tracked online. Contact the national office with your reference number.</p>
        </form>
      </div>
      <?php if ($result): ?>
        <div class="col-lg-8">
          <div class="panel">
            <div class="panel-head">
              <div>
                <div class="small text-uppercase text-muted-2">Reference</div>
                <h2 class="mono" style="font-size:1.1rem"><?= e($result['reference_no']) ?></h2>
              </div>
              <span class="badge <?= status_class($result['status']) ?>"><?= e(humanise($result['status'])) ?></span>
            </div>
            <h3 style="font-size:1rem"><?= e($result['subject']) ?></h3>
            <p class="small text-muted-2">Filed <?= e(fmt_datetime($result['created_at'])) ?> · <?= e(humanise($result['category'])) ?></p>
            <?php if ($result['resolution']): ?>
              <div class="note"><?= nl2br(e((string) $result['resolution'])) ?></div>
            <?php endif; ?>
            <?php if ($history): ?>
              <h4 class="h6 mt-4">Action history</h4>
              <ul class="timeline">
                <?php foreach ($history as $item): ?>
                  <?php $label = in_array($item['action_type'], ['allocated_to_state', 'assigned_to_district'], true) ? $item['action_type'] : ($item['new_status'] ?? $item['action_type']); ?>
                  <li><strong><?= e(humanise($label)) ?></strong><span><?= e(fmt_datetime($item['created_at'])) ?><?= $item['note'] ? ' — ' . e($item['note']) : '' ?></span></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
