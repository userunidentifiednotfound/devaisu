<?php /** @var array $petition, $photos, $supporters, $demands */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Petition <?= e($petition['reference_no']) ?></h1>
    <p class="small text-muted-2 mb-0">Filed <?= e(fmt_datetime($petition['created_at'])) ?> · <?= $petition['is_anonymous'] ? 'Anonymous' : e((string) ($petition['petitioner_email'] ?: 'No e-mail')) ?></p>
  </div>
  <div class="d-flex gap-1">
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/petitions/' . $petition['id'] . '/edit') ?>"><i class="fa-solid fa-pen me-1"></i>Change status</a>
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/petitions') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Back</a>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel">
      <div class="panel-head">
        <h2><?= e($petition['title']) ?></h2>
        <span class="badge <?= status_class($petition['status']) ?>"><?= e(humanise((string) $petition['status'])) ?></span>
      </div>
      <p class="small text-muted-2"><?= e(humanise((string) $petition['category'])) ?><?= $petition['institution_name'] ? ' · ' . e((string) $petition['institution_name']) : '' ?> · <?= number_format((int) $petition['support_count']) ?> supporters</p>
      <div class="article-body"><?= nl2br(e((string) $petition['description'])) ?></div>
      <div class="divider"></div>
      <h3 class="h6">Demands</h3>
      <?php if ($demands): ?>
        <ol class="ps-3 mb-0"><?php foreach ($demands as $demand): ?><li class="mb-2"><?= e((string) $demand) ?></li><?php endforeach; ?></ol>
      <?php else: ?>
        <p class="small text-muted-2 mb-0">No demands listed.</p>
      <?php endif; ?>
      <div class="divider"></div>
      <h3 class="h6">Proof photos</h3>
      <?php if (!$photos): ?>
        <p class="small text-muted-2 mb-0">No proof photos uploaded.</p>
      <?php else: ?>
        <div class="row g-2">
          <?php foreach ($photos as $photo): ?>
            <div class="col-6 col-md-4">
              <a href="<?= url('admin/petitions/' . $petition['id'] . '/proof/' . $photo['id']) ?>" target="_blank" rel="noopener">
                <img src="<?= url('admin/petitions/' . $petition['id'] . '/proof/' . $photo['id']) ?>" alt="Proof photo" class="img-fluid rounded" style="height:110px;width:100%;object-fit:cover;border:1px solid var(--aisu-border)">
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="panel">
      <div class="panel-head"><h2>Supporters (<?= number_format(count($supporters)) ?>)</h2></div>
      <?php if (!$supporters): ?>
        <p class="small text-muted-2 mb-0">No supporters yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-aisu">
            <thead><tr><th>Name</th><th>E-mail</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($supporters as $supporter): ?>
                <tr><td><?= e($supporter['name']) ?></td><td><?= e($supporter['email']) ?></td><td><?= e(fmt_date($supporter['created_at'])) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
