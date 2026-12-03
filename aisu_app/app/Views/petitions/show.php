<?php /** @var array $petition, $demands, $supporters, $errors; @var int $photoCount */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow"><?= e(humanise((string) $petition['category'])) ?></span>
    <h1><?= e($petition['title']) ?></h1>
    <p>Filed <?= e(fmt_date($petition['created_at'])) ?> · <?= number_format((int) $petition['support_count']) ?> supporter<?= (int) $petition['support_count'] === 1 ? '' : 's' ?> · <span class="badge <?= status_class($petition['status']) ?>"><?= e(humanise((string) $petition['status'])) ?></span></p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('petitions') ?>">Petitions</a><span>/</span><span><?= e($petition['reference_no']) ?></span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <div class="panel">
          <h2 class="h6">Background</h2>
          <div class="article-body"><?= nl2br(e((string) $petition['description'])) ?></div>
          <div class="divider"></div>
          <h2 class="h6">Demands</h2>
          <?php if ($demands): ?>
            <ol class="ps-3 mb-0">
              <?php foreach ($demands as $demand): ?><li class="mb-2"><?= e((string) $demand) ?></li><?php endforeach; ?>
            </ol>
          <?php else: ?>
            <p class="small text-muted-2 mb-0">No specific demands were listed.</p>
          <?php endif; ?>
          <div class="divider"></div>
          <p class="small text-muted-2 mb-0">
            Reference <span class="mono"><?= e($petition['reference_no']) ?></span>
            <?= $photoCount > 0 ? ' · ' . $photoCount . ' proof photo' . ($photoCount === 1 ? '' : 's') . ' on file (private)' : '' ?>
          </p>
        </div>
        <?php if ($supporters): ?>
          <div class="panel mt-4">
            <h2 class="h6">Recent supporters</h2>
            <ul class="timeline mt-3">
              <?php foreach ($supporters as $supporter): $parts = preg_split('/\s+/', trim((string) $supporter['name'])) ?: []; ?>
                <li><strong><?= e($parts[0] ?? 'Supporter') ?></strong><span><?= e(fmt_date($supporter['created_at'])) ?></span></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <h2 class="h6">Support this petition</h2>
          <p class="small text-muted-2">Add your name to the count. One support per e-mail address.</p>
          <?php if (!empty($errors['name']) || !empty($errors['email'])): ?>
            <div class="alert alert-danger py-2 small">Please correct the highlighted fields.</div>
          <?php endif; ?>
          <form method="post" action="<?= url('petitions/' . $petition['id'] . '/support') ?>" data-once>
            <?= csrf_field() ?>
            <div class="mb-2">
              <label class="form-label" for="support-name">Name</label>
              <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="support-name" name="name" value="<?= attr(old('name')) ?>" required>
              <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
              <label class="form-label" for="support-email">E-mail</label>
              <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="support-email" name="email" value="<?= attr(old('email')) ?>" required>
              <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <button class="btn btn-brand w-100" type="submit">Add my support</button>
          </form>
        </div>
        <div class="panel mt-4">
          <h3 class="h6">Share</h3>
          <p class="small text-muted-2">Copy this link and send it to students who should support the petition.</p>
          <input class="form-control form-control-sm" type="text" readonly value="<?= attr(url('petitions/' . $petition['id'])) ?>" onclick="this.select()">
        </div>
        <a class="btn btn-outline-navy w-100 mt-3" href="<?= url('petitions') ?>">All petitions</a>
      </aside>
    </div>
  </div>
</section>
