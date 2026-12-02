<?php /** @var string $applicationNo, $kind, $email */ ?>
<section class="section">
  <div class="container" style="max-width:700px">
    <div class="form-card text-center">
      <span class="icon-tile" style="width:64px;height:64px;font-size:1.5rem"><i class="fa-solid fa-check"></i></span>
      <h1 style="font-size:1.7rem"><?= e($kind) ?> submitted</h1>
      <p>Thank you. Your application has been received and is now in the review queue.</p>
      <div class="p-3 rounded-3 mb-3" style="background:var(--aisu-cream-2)">
        <div class="small text-uppercase text-muted-2">Your reference number</div>
        <div class="mono fw-bold" style="font-size:1.4rem;color:var(--aisu-burnt)"><?= e($applicationNo) ?></div>
      </div>
      <p class="small text-muted-2">A confirmation has been sent to <strong><?= e($email) ?></strong>. Keep this reference number for all correspondence. Decisions are communicated by e-mail; no password is ever sent.</p>
      <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
        <a class="btn btn-brand" href="<?= url('/') ?>">Back to home</a>
        <a class="btn btn-outline-navy" href="<?= url('contact') ?>">Contact the office</a>
      </div>
    </div>
  </div>
</section>
