<?php /** @var array $internship, $errors; @var bool $applied */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow"><?= e($internship['department'] ?: 'Internship') ?></span>
    <h1><?= e($internship['title']) ?></h1>
    <p><?= e(humanise($internship['mode'])) ?> · <?= e($internship['duration'] ?: 'Flexible duration') ?> · <?= (int) $internship['seats'] ?> seat(s)</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('internships') ?>">Internships</a><span>/</span><span>Details</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <h2 class="h4">About the role</h2>
        <div class="article-body"><?= nl2br(e((string) $internship['description'])) ?></div>
        <?php if ($internship['eligibility']): ?>
          <h3 class="h5 mt-4">Eligibility</h3>
          <div class="article-body"><?= nl2br(e((string) $internship['eligibility'])) ?></div>
        <?php endif; ?>

        <?php if ($applied): ?>
          <div class="alert alert-success mt-4"><i class="fa-solid fa-check me-2"></i>Your application has been received. Shortlisted candidates will be contacted by e-mail.</div>
        <?php endif; ?>

        <?php if ($internship['status'] === 'open'): ?>
          <h3 class="h5 mt-5">Apply</h3>
          <form class="form-card" method="post" action="<?= url('internships/' . $internship['slug'] . '/apply') ?>" enctype="multipart/form-data" data-once>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label required" for="full_name">Full name</label>
                <input class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= attr(old('full_name')) ?>" required>
                <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label required" for="email">E-mail</label>
                <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label required" for="mobile">Mobile</label>
                <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" inputmode="numeric" value="<?= attr(old('mobile')) ?>" required>
                <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label required" for="institution_name">Institution</label>
                <input class="form-control <?= isset($errors['institution_name']) ? 'is-invalid' : '' ?>" id="institution_name" name="institution_name" value="<?= attr(old('institution_name')) ?>" required>
                <?php if (isset($errors['institution_name'])): ?><div class="invalid-feedback"><?= e($errors['institution_name']) ?></div><?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="course">Course</label>
                <input class="form-control" id="course" name="course" value="<?= attr(old('course')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="year_of_study">Year of study</label>
                <input class="form-control" id="year_of_study" name="year_of_study" value="<?= attr(old('year_of_study')) ?>">
              </div>
              <div class="col-12">
                <label class="form-label required" for="statement">Statement of purpose</label>
                <textarea class="form-control <?= isset($errors['statement']) ? 'is-invalid' : '' ?>" id="statement" name="statement" rows="4" required placeholder="Why are you suited to this role? (minimum 50 characters)"><?= e(old('statement')) ?></textarea>
                <?php if (isset($errors['statement'])): ?><div class="invalid-feedback"><?= e($errors['statement']) ?></div><?php endif; ?>
              </div>
              <div class="col-12">
                <label class="form-label required" for="resume">Resume (PDF, max 5 MB)</label>
                <input class="form-control <?= isset($errors['resume']) ? 'is-invalid' : '' ?>" type="file" id="resume" name="resume" accept=".pdf" required>
                <?php if (isset($errors['resume'])): ?><div class="invalid-feedback"><?= e($errors['resume']) ?></div><?php endif; ?>
              </div>
            </div>
            <button class="btn btn-brand mt-4" type="submit">Submit application</button>
          </form>
        <?php else: ?>
          <div class="note mt-4">Applications for this internship are closed.</div>
        <?php endif; ?>
      </div>
      <aside class="col-lg-5">
        <div class="form-card">
          <h2 class="h6">At a glance</h2>
          <ul class="list-unstyled small mb-0">
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Mode</span><strong><?= e(humanise($internship['mode'])) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Location</span><strong><?= e($internship['location'] ?: '—') ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Duration</span><strong><?= e($internship['duration'] ?: 'Flexible') ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Stipend</span><strong><?= e($internship['stipend'] ?: '—') ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Seats</span><strong><?= (int) $internship['seats'] ?></strong></li>
            <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Apply by</span><strong><?= e(fmt_date($internship['application_deadline'])) ?></strong></li>
          </ul>
        </div>
        <div class="panel mt-4" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <h3 style="font-size:.9rem">What interns receive</h3>
          <p class="small mb-0">A named mentor, weekly written feedback, and a completion certificate with a verifiable number on successful completion.</p>
        </div>
      </aside>
    </div>
  </div>
</section>
