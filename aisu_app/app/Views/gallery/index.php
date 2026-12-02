<?php /** @var array $albums, $latest */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Gallery</span>
    <h1>Moments from the union</h1>
    <p>Programmes, conferences, campus drives and award ceremonies from across India.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Gallery</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if ($albums): ?>
      <h2 class="mb-4">Albums</h2>
      <div class="row g-4 mb-5">
        <?php foreach ($albums as $album): ?>
          <div class="col-md-6 col-lg-4">
            <a class="card-news" href="<?= url('gallery/' . $album['slug']) ?>">
              <div class="card-news__media"><img src="<?= upload_url($album['cover_path']) ?>" alt="" loading="lazy"></div>
              <div class="card-news__body">
                <span class="card-news__meta"><?= e(fmt_date($album['event_date'])) ?> · <?= (int) $album['photo_count'] ?> photos</span>
                <h3><?= e($album['title']) ?></h3>
                <p><?= e(mb_strimwidth((string) $album['description'], 0, 100, '…')) ?></p>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <h2 class="mb-4">Latest photographs</h2>
    <?php if (!$latest): ?>
      <div class="panel empty-state"><i class="fa-regular fa-images"></i>Photos will appear here after the first event album is published.</div>
    <?php else: ?>
      <div class="gallery-grid">
        <?php foreach ($latest as $photo): ?>
          <a class="gallery-item" href="<?= upload_url($photo['image_path']) ?>" target="_blank" rel="noopener">
            <img src="<?= upload_url($photo['image_path']) ?>" alt="<?= attr($photo['caption'] ?: 'AISU photograph') ?>" loading="lazy">
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
