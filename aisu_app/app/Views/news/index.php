<?php /** @var array $pager; @var string $type; @var array $types */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Newsroom</span>
    <h1>News & Announcements</h1>
    <p>Official statements, programme updates and achievements from across the union.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>News</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="d-flex flex-wrap gap-2 mb-4">
      <a class="chip <?= $type === '' ? 'active' : '' ?>" href="<?= url('news') ?>">All</a>
      <?php foreach ($types as $item): ?>
        <a class="chip <?= $type === $item ? 'active' : '' ?>" href="<?= url('news?type=' . $item) ?>"><?= e(humanise($item)) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if (!$pager['items']): ?>
      <div class="panel empty-state"><i class="fa-regular fa-newspaper"></i>No articles published yet.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($pager['items'] as $article): ?>
          <div class="col-md-6 col-lg-4">
            <article class="card-news">
              <a class="card-news__media" href="<?= url('news/' . $article['slug']) ?>">
                <img src="<?= upload_url($article['image_path']) ?>" alt="" loading="lazy">
              </a>
              <div class="card-news__body">
                <span class="card-news__meta"><?= e(humanise($article['type'])) ?> · <?= e(fmt_date($article['published_at'])) ?></span>
                <h3><a href="<?= url('news/' . $article['slug']) ?>"><?= e($article['title']) ?></a></h3>
                <p><?= e(mb_strimwidth((string) ($article['excerpt'] ?: strip_tags((string) $article['body'])), 0, 130, '…')) ?></p>
                <a class="small fw-medium mt-auto" href="<?= url('news/' . $article['slug']) ?>">Read more <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
      <?= paginate_links($pager, url('news?type=' . $type)) ?>
    <?php endif; ?>
  </div>
</section>
