<?php /** @var array $errors; @var bool $staff */ ?>
<section class="auth-wrap">
  <div class="container">
    <div class="row g-4 align-items-stretch justify-content-center">
      <div class="col-lg-5 d-none d-lg-block">
        <div class="auth-aside">
          <span class="eyebrow">Member portal</span>
          <h2>One account for membership, competitions and certificates.</h2>
          <p class="mt-3">Sign in to download your digital membership card, track applications, view certificates and take part in quizzes.</p>
          <ul class="mt-4">
            <li>Your membership number and validity</li>
            <li>Application and complaint status</li>
            <li>Certificates with public verification</li>
          </ul>
        </div>
      </div>
      <div class="col-md-8 col-lg-6">
        <div class="auth-card">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <h1 class="mb-0">Sign in</h1>
            <a class="small" href="<?= url('register') ?>">Create account</a>
          </div>
          <p class="small text-muted-2 mb-4"><?= $staff ? 'Staff portal access.' : 'Use your e-mail address or AISU membership number.' ?></p>
          <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>
          <form method="post" action="<?= url('login') ?>" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="portal" value="<?= $staff ? 'admin' : '' ?>">
            <div class="mb-3">
              <label class="form-label required" for="identifier">E-mail or membership number</label>
              <input class="form-control" id="identifier" name="identifier" value="<?= attr(old('identifier')) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-3">
              <label class="form-label required" for="password">Password</label>
              <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember" disabled>
                <label class="form-check-label small text-muted-2" for="remember">Sessions last 2 hours</label>
              </div>
              <a class="small" href="<?= url('forgot-password') ?>">Forgot password?</a>
            </div>
            <button class="btn btn-brand w-100 btn-lg" type="submit">Sign in</button>
          </form>
          <div class="divider my-4"></div>
          <p class="small text-muted-2 mb-0">Accounts are activated through a one-time e-mail link. AISU never sends passwords by e-mail.</p>
          <p class="small mb-0 mt-2"><a href="<?= url('admin') ?>">Staff portal</a> · <a href="<?= url('verify') ?>">Verify a certificate</a></p>
        </div>
      </div>
    </div>
  </div>
</section>
