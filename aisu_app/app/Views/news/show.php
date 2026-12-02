<?php /** @var array $article, $related */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow"><?= e(humanise($article['type'])) ?> · <?= e(fmt_date($article['published_at'])) ?></span>
    <h1 style="max-width:900px"><?= e($article['title']) ?></h1>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('news') ?>">News</a><span>/</span><span>Article</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <?php if ($article['image_path']): ?>
          <img class="w-100 rounded-3 mb-4" src="<?= upload_url($article['image_path']) ?>" alt="">
        <?php endif; ?>
        <?php if ($article['excerpt']): ?>
          <p class="serif" style="font-size:1.1rem;color:var(--aisu-navy)"><?= e($article['excerpt']) ?></p>
        <?php endif; ?>
        <div class="article-body">
          <?= nl2br(e((string) $article['body'])) ?>
        </div>
        <div class="divider"></div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <span class="small text-muted-2"><i class="fa-regular fa-eye me-1"></i><?= number_format((int) $article['views']) ?> views</span>
          <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-navy" href="<?= url('news') ?>">Back to news</a>
            <a class="btn btn-sm btn-brand" href="<?= url('join') ?>">Join AISU</a>
          </div>
        </div>
      </div>
      <aside class="col-lg-4">
        <div class="panel">
          <h2 style="font-size:1rem">More from AISU</h2>
          <div class="d-grid gap-3 mt-3">
            <?php foreach ($related as $item): ?>
              <a class="d-flex gap-3 align-items-start" href="<?= url('news/' . $item['slug']) ?>">
                <img src="<?= upload_url($item['image_path']) ?>" alt="" width="72" height="56" style="object-fit:cover;border-radius:8px" loading="lazy">
                <span>
                  <strong class="d-block" style="font-size:.86rem;color:var(--aisu-navy)"><?= e(mb_strimwidth((string) $item['title'], 0, 62, '…')) ?></strong>
                  <small class="text-muted-2"><?= e(fmt_date($item['published_at'])) ?></small>
                </span>
              </a>
            <?php endforeach; ?>
            <?php if (!$related): ?><small class="text-muted-2">No related articles.</small><?php endif; ?>
          </div>
        </div>
        <div class="panel mt-4" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <h2 style="font-size:1rem">Verify a certificate</h2>
          <p class="small mb-2">Every AISU certificate carries a unique number and verification code.</p>
          <a class="btn btn-sm btn-brand" href="<?= url('verify') ?>">Open verification</a>
        </div>
      </aside>
    </div>
  </div>
</section>
