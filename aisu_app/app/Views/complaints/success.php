<?php /** @var string $reference; @var bool $anonymous */ ?>
<section class="section">
  <div class="container" style="max-width:680px">
    <div class="form-card text-center">
      <span class="icon-tile" style="width:64px;height:64px;font-size:1.5rem"><i class="fa-solid fa-shield-halved"></i></span>
      <h1 style="font-size:1.6rem">Complaint registered</h1>
      <p>Your complaint has been recorded confidentially.<?= $anonymous ? '' : ' A confirmation has been sent to your e-mail address.' ?></p>
      <div class="p-3 rounded-3 mb-3" style="background:var(--aisu-cream-2)">
        <div class="small text-uppercase text-muted-2">Reference number</div>
        <div class="mono fw-bold" style="font-size:1.4rem;color:var(--aisu-burnt)"><?= e($reference) ?></div>
      </div>
      <?php if ($anonymous): ?>
        <div class="note text-start">Keep this reference number. Anonymous complaints cannot be looked up without it, and no status e-mails can be sent.</div>
      <?php else: ?>
        <p class="small text-muted-2">Use this reference, together with your e-mail address, to track the status at any time.</p>
        <a class="btn btn-brand" href="<?= url('complaints/track') ?>">Track this complaint</a>
      <?php endif; ?>
    </div>
  </div>
</section>
