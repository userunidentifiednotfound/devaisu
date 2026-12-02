<?php /** @var array $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Get in touch</span>
    <h1>Contact Us</h1>
    <p>The national office responds to enquiries within three working days. For student welfare issues, use the confidential complaints desk.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Contact</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <form class="form-card" method="post" action="<?= url('contact') ?>" data-once>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required" for="name">Your name</label>
              <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= attr(old('name')) ?>" required>
              <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="email">E-mail</label>
              <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
              <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="mobile">Mobile</label>
              <input class="form-control" id="mobile" name="mobile" inputmode="numeric" value="<?= attr(old('mobile')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="subject">Subject</label>
              <input class="form-control <?= isset($errors['subject']) ? 'is-invalid' : '' ?>" id="subject" name="subject" value="<?= attr(old('subject')) ?>" required>
              <?php if (isset($errors['subject'])): ?><div class="invalid-feedback"><?= e($errors['subject']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label required" for="message">Message</label>
              <textarea class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>" id="message" name="message" rows="6" required><?= e(old('message')) ?></textarea>
              <?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= e($errors['message']) ?></div><?php endif; ?>
            </div>
          </div>
          <button class="btn btn-brand mt-4" type="submit">Send message</button>
        </form>
      </div>
      <div class="col-lg-5">
        <div class="form-card">
          <h2 class="h6">National office</h2>
          <ul class="list-unstyled small">
            <li class="d-flex gap-2 py-2"><i class="fa-solid fa-location-dot text-orange mt-1"></i><span><?= e(setting('site.address', 'New Delhi, India')) ?></span></li>
            <li class="d-flex gap-2 py-2"><i class="fa-regular fa-envelope text-orange mt-1"></i><a href="mailto:<?= attr(setting('site.email', '')) ?>"><?= e(setting('site.email', '')) ?></a></li>
            <li class="d-flex gap-2 py-2"><i class="fa-solid fa-phone text-orange mt-1"></i><span><?= e(setting('site.phone', '')) ?></span></li>
          </ul>
          <div class="divider my-3"></div>
          <h3 class="h6">Other desks</h3>
          <ul class="list-unstyled small mb-0">
            <li class="py-1"><a href="<?= url('complaints') ?>">Student grievance desk</a> — confidential</li>
            <li class="py-1"><a href="<?= url('verify') ?>">Certificate verification</a></li>
            <li class="py-1"><a href="<?= url('join/affiliation') ?>">Institutional affiliation</a></li>
            <li class="py-1"><a href="<?= url('internships') ?>">Internship programme</a></li>
          </ul>
        </div>
        <div class="mini-map mt-4">
          <div class="text-center"><i class="fa-solid fa-map-location-dot fa-2x mb-2"></i><div class="small">National office location shared on request</div></div>
        </div>
      </div>
    </div>
  </div>
</section>
