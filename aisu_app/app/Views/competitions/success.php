<?php /** @var array $competition; @var string $registrationNo */ ?>
<section class="section">
  <div class="container" style="max-width:720px">
    <div class="form-card text-center">
      <span class="icon-tile" style="width:64px;height:64px;font-size:1.5rem"><i class="fa-solid fa-check"></i></span>
      <h1 style="font-size:1.7rem">Registration confirmed</h1>
      <p>You are registered for <strong><?= e($competition['title']) ?></strong>. Keep your registration number safe — you will need it, together with this e-mail address, to submit your entry.</p>
      <div class="p-3 rounded-3 mb-3" style="background:var(--aisu-cream-2)">
        <div class="small text-uppercase text-muted-2">Registration number</div>
        <div class="mono fw-bold" style="font-size:1.35rem;color:var(--aisu-burnt)"><?= e($registrationNo) ?></div>
      </div>
      <p class="small text-muted-2">A confirmation e-mail has been sent. If it does not arrive, check your spam folder or contact the national office.</p>
      <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
        <a class="btn btn-brand" href="<?= url('competitions/' . $competition['slug'] . '/submit') ?>">Submit an entry</a>
        <a class="btn btn-outline-navy" href="<?= url('competitions') ?>">All competitions</a>
      </div>
    </div>
  </div>
</section>
