<?php /** @var array $album, $items */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow"><?= e(fmt_date($album['event_date'])) ?></span>
    <h1><?= e($album['title']) ?></h1>
    <p><?= e((string) $album['description']) ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('gallery') ?>">Gallery</a><span>/</span><span><?= e($album['title']) ?></span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (!$items): ?>
      <div class="panel empty-state"><i class="fa-regular fa-images"></i>No photographs have been added to this album yet.</div>
    <?php else: ?>
      <div class="gallery-grid">
        <?php foreach ($items as $item): ?>
          <a class="gallery-item" href="<?= upload_url($item['image_path']) ?>" target="_blank" rel="noopener">
            <img src="<?= upload_url($item['image_path']) ?>" alt="<?= attr($item['caption'] ?: $item['title'] ?: 'AISU photograph') ?>" loading="lazy">
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <a class="btn btn-outline-navy mt-4" href="<?= url('gallery') ?>"><i class="fa-solid fa-arrow-left-long me-2"></i>All albums</a>
  </div>
</section>
