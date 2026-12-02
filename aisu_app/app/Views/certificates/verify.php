<?php /** @var array $errors; @var array|null $result; @var string $query */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Trust & transparency</span>
    <h1>Certificate Verification</h1>
    <p>Confirm that an AISU certificate is genuine. Enter the certificate number or the verification code printed on it.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Verify</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <div class="col-lg-6">
        <form class="form-card" method="post" action="<?= url('verify') ?>" data-once>
          <?= csrf_field() ?>
          <label class="form-label required" for="query">Certificate number or verification code</label>
          <div class="input-group">
            <input class="form-control <?= isset($errors['query']) ? 'is-invalid' : '' ?>" id="query" name="query" value="<?= attr($query) ?>" placeholder="AISUCERTCOMP2026000145" required autocomplete="off">
            <button class="btn btn-brand" type="submit">Verify</button>
          </div>
          <?php if (isset($errors['query'])): ?><div class="invalid-feedback d-block"><?= e($errors['query']) ?></div><?php endif; ?>
          <p class="form-text mt-3">Certificate numbers look like <span class="mono">AISUCERTCOMP2026000145</span>. Verification is free and does not require an account.</p>
        </form>

        <?php if ($query !== '' && !$result): ?>
          <div class="alert alert-danger mt-4"><i class="fa-solid fa-circle-xmark me-2"></i>No certificate matches <strong><?= e($query) ?></strong>. Check the number and try again, or contact the national office.</div>
        <?php endif; ?>

        <?php if ($result): ?>
          <?php $valid = $result['status'] === 'issued'; ?>
          <div class="form-card mt-4" style="border-color:<?= $valid ? '#C9EBD5' : '#F5CBCB' ?>">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div>
                <div class="small text-uppercase text-muted-2">Verification result</div>
                <h2 class="h5 mb-0"><?= $valid ? 'Authentic certificate' : 'Certificate revoked' ?></h2>
              </div>
              <span class="badge <?= $valid ? 'badge-success' : 'badge-danger' ?>"><?= $valid ? 'Verified' : 'Revoked' ?></span>
            </div>
            <ul class="list-unstyled small mb-3">
              <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Certificate no.</span><strong class="mono"><?= e($result['certificate_no']) ?></strong></li>
              <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Recipient</span><strong><?= e($result['recipient_name']) ?></strong></li>
              <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Programme</span><strong class="text-end"><?= e($result['program_name']) ?></strong></li>
              <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Type</span><strong><?= e($result['certificate_type']) ?></strong></li>
              <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Issued on</span><strong><?= e(fmt_date((string) $result['issue_date'], 'd F Y')) ?></strong></li>
              <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Verification code</span><strong class="mono"><?= e($result['verification_code']) ?></strong></li>
            </ul>
            <div class="d-flex gap-2 align-items-center">
              <?php if ($valid): ?>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=<?= rawurlencode(url('verify')) ?>%3Fcode%3D<?= rawurlencode((string) $result['verification_code']) ?>" alt="QR code for verification" width="110" height="110" style="border:1px solid var(--aisu-border);border-radius:8px" loading="lazy">
                <div class="small text-muted-2">Scan to open the verification page, then enter code <span class="mono"><?= e($result['verification_code']) ?></span>.</div>
              <?php endif; ?>
            </div>
            <?php if ($valid): ?>
              <a class="btn btn-brand mt-3" href="<?= url('certificates/' . $result['certificate_no'] . '/download') ?>"><i class="fa-solid fa-download me-2"></i>Download certificate</a>
            <?php else: ?>
              <div class="alert alert-danger mb-0 mt-3">This certificate was revoked and is not valid for any purpose.</div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="col-lg-5">
        <div class="panel">
          <h2 class="h6">How verification works</h2>
          <p class="small">Every certificate issued through this platform receives a sequential certificate number and a random verification code. The public verification page reads directly from the certificate register — no certificate can be verified without a matching record.</p>
          <h3 class="h6 mt-4">What this confirms</h3>
          <ul class="small text-muted-2">
            <li>The certificate was issued by AISU4India</li>
            <li>The recipient name and programme match our records</li>
            <li>The certificate has not been revoked</li>
          </ul>
          <div class="note mt-3">If a certificate fails verification, do not rely on it. Report it to <?= e(setting('site.email', 'the national office')) ?>.</div>
        </div>
      </div>
    </div>
  </div>
</section>
