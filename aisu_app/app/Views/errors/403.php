<section class="section">
  <div class="container text-center" style="max-width:640px;padding-top:3rem;padding-bottom:3rem">
    <div class="section-label">403</div>
    <h1>Access denied</h1>
    <p class="mb-4">Your account does not have permission to view this page. If you believe this is an error, contact the national office.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
      <a class="btn btn-brand" href="<?= url('/') ?>">Home</a>
      <?php if (auth()): ?><a class="btn btn-outline-navy" href="<?= url('dashboard') ?>">My dashboard</a><?php endif; ?>
      <a class="btn btn-outline-navy" href="<?= url('contact') ?>">Contact</a>
    </div>
  </div>
</section>
