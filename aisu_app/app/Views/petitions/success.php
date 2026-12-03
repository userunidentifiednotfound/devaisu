<?php /** @var string $reference; @var int $petitionId */ ?>
<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="form-card text-center">
          <div class="mb-3" style="font-size:2.4rem;color:var(--aisu-orange)"><i class="fa-solid fa-file-signature"></i></div>
          <h1 class="h3">Petition filed</h1>
          <p class="text-muted-2">Your petition has been recorded with reference <strong class="mono"><?= e($reference) ?></strong>.</p>
          <p class="small text-muted-2">Share the petition page so other students can add their support. Proof photos were stored privately for authorised staff.</p>
          <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
            <a class="btn btn-brand" href="<?= url('petitions/' . (int) $petitionId) ?>">Open petition page</a>
            <a class="btn btn-outline-navy" href="<?= url('petitions') ?>">All petitions</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
