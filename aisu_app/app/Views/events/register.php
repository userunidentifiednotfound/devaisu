<?php /** @var array $event, $errors; @var bool $paymentsReady, $paid */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Event registration</span>
    <h1><?= e($event['title']) ?></h1>
    <p><?= e(fmt_datetime($event['start_at'])) ?><?= $event['venue'] ? ' · ' . e($event['venue']) : '' ?> · Fee <?= e(money($event['fee'])) ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('events') ?>">Events</a><span>/</span><span>Register</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <?php if ($paid): ?>
          <div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i>Payment received — your registration is confirmed. A confirmation e-mail has been sent.</div>
        <?php endif; ?>

        <?php if (!$paymentsReady): ?>
          <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-2"></i>Online payment is not available yet. Please contact the national office to register for this event.</div>
        <?php endif; ?>

        <form class="form-card" method="post" action="<?= url('events/' . $event['slug'] . '/register') ?>" data-once>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required" for="name">Full name</label>
              <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= attr(old('name')) ?>" required>
              <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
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
              <label class="form-label required" for="institution">Institution</label>
              <input class="form-control <?= isset($errors['institution']) ? 'is-invalid' : '' ?>" id="institution" name="institution" value="<?= attr(old('institution')) ?>" required>
              <?php if (isset($errors['institution'])): ?><div class="invalid-feedback"><?= e($errors['institution']) ?></div><?php endif; ?>
            </div>
          </div>
          <p class="form-text mt-3">You will be taken to Razorpay's secure checkout. The payment is confirmed only after Razorpay's signature is verified on this site.</p>
          <button class="btn btn-brand btn-lg mt-2" type="submit" <?= $paymentsReady ? '' : 'disabled' ?>>Continue to secure payment</button>
        </form>
      </div>
      <aside class="col-lg-5">
        <div class="form-card">
          <h2 class="h6">Fee summary</h2>
          <ul class="list-unstyled small mb-0">
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Event</span><strong class="text-end"><?= e($event['title']) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Date</span><strong><?= e(fmt_date($event['start_at'])) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Venue</span><strong><?= e($event['venue'] ?: humanise($event['mode'])) ?></strong></li>
            <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Registration fee</span><strong><?= e(money($event['fee'])) ?></strong></li>
          </ul>
        </div>
        <div class="panel mt-4" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <h3 style="font-size:.9rem">Payment security</h3>
          <p class="small mb-0">Card and UPI details are entered on Razorpay's checkout, never on this site. A registration is confirmed only when the gateway signature matches.</p>
        </div>
      </aside>
    </div>
  </div>
</section>
