<?php /** @var array $internships */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Programmes</span>
    <h1>Internships</h1>
    <p>Structured placements with documented weekly progress, mentor feedback and verified completion certificates.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Internships</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (!$internships): ?>
      <div class="panel empty-state"><i class="fa-solid fa-briefcase"></i>No internships are open right now.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($internships as $internship): ?>
          <div class="col-md-6">
            <div class="card-aisu h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start">
                <span class="badge badge-navy"><?= e($internship['department'] ?: 'General') ?></span>
                <span class="badge <?= status_class($internship['status']) ?>"><?= e(humanise($internship['status'])) ?></span>
              </div>
              <h3 class="mt-2"><?= e($internship['title']) ?></h3>
              <p class="small"><?= e(mb_strimwidth(strip_tags((string) $internship['description']), 0, 160, '…')) ?></p>
              <ul class="list-unstyled small text-muted-2 d-grid gap-1">
                <li><i class="fa-solid fa-location-dot me-2"></i><?= e($internship['location'] ?: humanise($internship['mode'])) ?></li>
                <li><i class="fa-regular fa-clock me-2"></i><?= e($internship['duration'] ?: 'Flexible') ?> · <?= (int) $internship['seats'] ?> seat(s)</li>
                <li><i class="fa-solid fa-indian-rupee-sign me-2"></i><?= e($internship['stipend'] ?: 'Unpaid / stipend on completion') ?></li>
              </ul>
              <div class="mt-auto pt-3 d-flex justify-content-between align-items-center">
                <small class="text-muted-2">Apply by <?= e(fmt_date($internship['application_deadline'])) ?></small>
                <a class="btn btn-sm btn-brand" href="<?= url('internships/' . $internship['slug']) ?>" <?= $internship['status'] !== 'open' ? 'aria-disabled="true"' : '' ?>>View</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
