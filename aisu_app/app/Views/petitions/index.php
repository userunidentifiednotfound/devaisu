<?php /** @var array $pager */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Collective voice</span>
    <h1>Petitions</h1>
    <p>Back a cause, add your support, and follow the response. Every petition is public; proof photos stay private to authorised staff.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Petitions</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <p class="small text-muted-2 mb-0"><?= number_format((int) $pager['total']) ?> petition<?= (int) $pager['total'] === 1 ? '' : 's' ?> filed.</p>
      <a class="btn btn-brand" href="<?= url('petitions/create') ?>"><i class="fa-solid fa-pen-nib me-1"></i>File a petition</a>
    </div>
    <?php if (!$pager['items']): ?>
      <div class="empty-state"><i class="fa-solid fa-file-signature"></i>No petitions have been filed yet.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($pager['items'] as $petition): ?>
          <div class="col-md-6 col-lg-4">
            <article class="panel h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="badge <?= status_class($petition['status']) ?>"><?= e(humanise((string) $petition['status'])) ?></span>
                <span class="small text-muted-2"><?= number_format((int) $petition['support_count']) ?> supporter<?= (int) $petition['support_count'] === 1 ? '' : 's' ?></span>
              </div>
              <h2 class="h6"><?= e($petition['title']) ?></h2>
              <p class="small text-muted-2 flex-grow-1"><?= e(mb_strimwidth((string) $petition['description'], 0, 150, '…')) ?></p>
              <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="small text-muted-2"><?= e(fmt_date($petition['created_at'])) ?></span>
                <a class="btn btn-sm btn-outline-navy" href="<?= url('petitions/' . $petition['id']) ?>">View &amp; support</a>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">
        <small class="text-muted-2">Showing <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> of <?= number_format((int) $pager['total']) ?></small>
        <?= paginate_links($pager, url('petitions')) ?>
      </div>
    <?php endif; ?>
  </div>
</section>
