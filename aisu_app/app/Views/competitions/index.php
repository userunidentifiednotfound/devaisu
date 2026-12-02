<?php /** @var array $competitions */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Compete</span>
    <h1>Competitions</h1>
    <p>National contests evaluated against published criteria, with verifiable certificates for every recognised entry.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Competitions</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (!$competitions): ?>
      <div class="panel empty-state"><i class="fa-solid fa-trophy"></i>No competitions are open right now. Check back soon.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($competitions as $competition): ?>
          <div class="col-md-6 col-lg-4">
            <article class="card-news">
              <div class="card-news__media" style="aspect-ratio:16/8;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#202D4C,#2C3B5F)">
                <i class="fa-solid fa-trophy" style="font-size:2.4rem;color:rgba(244,119,22,.85)"></i>
              </div>
              <div class="card-news__body">
                <div class="d-flex justify-content-between">
                  <span class="card-news__meta"><?= e($competition['category'] ?: 'General') ?></span>
                  <span class="badge <?= status_class($competition['status']) ?>"><?= e(humanise($competition['status'])) ?></span>
                </div>
                <h3><?= e($competition['title']) ?></h3>
                <p><?= e(mb_strimwidth(strip_tags((string) $competition['description']), 0, 120, '…')) ?></p>
                <div class="d-flex flex-wrap gap-3 small text-muted-2 mt-2">
                  <span><i class="fa-regular fa-calendar me-1"></i><?= e(fmt_date($competition['start_date'])) ?></span>
                  <span><i class="fa-solid fa-users me-1"></i><?= (int) $competition['registered'] ?> registered</span>
                  <?php if ((float) $competition['fee'] > 0): ?><span><i class="fa-solid fa-indian-rupee-sign me-1"></i><?= e(money($competition['fee'], '')) ?></span><?php endif; ?>
                </div>
                <div class="d-flex gap-2 mt-3">
                  <a class="btn btn-sm btn-outline-navy" href="<?= url('competitions/' . $competition['slug']) ?>">Details</a>
                  <?php if ($competition['status'] === 'published'): ?>
                    <a class="btn btn-sm btn-brand" href="<?= url('competitions/' . $competition['slug'] . '/register') ?>">Register</a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
