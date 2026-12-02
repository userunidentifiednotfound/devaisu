<?php /** @var array $templates, $types, $errors */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Issue Certificate</h1>
    <p class="small text-muted-2 mb-0">A sequential certificate number and a random verification code are generated on save.</p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/certificates') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Back</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="panel">
      <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>
      <form method="post" action="<?= url('admin/certificates/issue') ?>" data-once>
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label required" for="recipient_name">Recipient name</label>
            <input class="form-control <?= isset($errors['recipient_name']) ? 'is-invalid' : '' ?>" id="recipient_name" name="recipient_name" value="<?= attr(old('recipient_name')) ?>" required>
            <?php if (isset($errors['recipient_name'])): ?><div class="invalid-feedback"><?= e($errors['recipient_name']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="recipient_email">Recipient e-mail</label>
            <input class="form-control <?= isset($errors['recipient_email']) ? 'is-invalid' : '' ?>" type="email" id="recipient_email" name="recipient_email" value="<?= attr(old('recipient_email')) ?>">
            <?php if (isset($errors['recipient_email'])): ?><div class="invalid-feedback"><?= e($errors['recipient_email']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label required" for="certificate_type">Certificate type</label>
            <select class="form-select" id="certificate_type" name="certificate_type">
              <?php foreach ($types as $type): ?>
                <option value="<?= $type ?>" <?= old('certificate_type') === $type ? 'selected' : '' ?>><?= $type ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label required" for="program_name">Programme / event name</label>
            <input class="form-control <?= isset($errors['program_name']) ? 'is-invalid' : '' ?>" id="program_name" name="program_name" value="<?= attr(old('program_name')) ?>" required>
            <?php if (isset($errors['program_name'])): ?><div class="invalid-feedback"><?= e($errors['program_name']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="program_code">Programme code</label>
            <input class="form-control text-uppercase" id="program_code" name="program_code" value="<?= attr(old('program_code', 'GEN')) ?>" maxlength="12">
            <div class="form-text">Used inside the certificate number.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label required" for="issue_date">Issue date</label>
            <input class="form-control" type="date" id="issue_date" name="issue_date" value="<?= attr(old('issue_date', date('Y-m-d'))) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="valid_until">Valid until (optional)</label>
            <input class="form-control" type="date" id="valid_until" name="valid_until" value="<?= attr(old('valid_until')) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="template_id">Template</label>
            <select class="form-select" id="template_id" name="template_id">
              <option value="">Default certificate design</option>
              <?php foreach ($templates as $template): ?>
                <option value="<?= (int) $template['id'] ?>" <?= (string) old('template_id') === (string) $template['id'] ? 'selected' : '' ?>><?= e($template['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" value="1" id="send_email" name="send_email" checked>
              <label class="form-check-label small" for="send_email">E-mail the certificate link to the recipient</label>
            </div>
          </div>
        </div>
        <button class="btn btn-brand mt-4" type="submit">Issue certificate</button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <h2 class="h6">Number format</h2>
      <p class="small text-muted-2">Certificates use <span class="mono">AISUCERT + programme code + year + serial</span>, for example <span class="mono">AISUCERTCOMP2026000145</span>.</p>
      <h3 class="h6 mt-4">Placeholders</h3>
      <p class="small text-muted-2 mb-2">Custom templates can use:</p>
      <ul class="small text-muted-2">
        <li><span class="mono">{{ParticipantName}}</span></li>
        <li><span class="mono">{{ProgramName}}</span></li>
        <li><span class="mono">{{CertificateNo}}</span></li>
        <li><span class="mono">{{IssueDate}}</span></li>
        <li><span class="mono">{{CertificateType}}</span></li>
      </ul>
      <div class="note">Certificates can be revoked at any time; verification then reports the certificate as revoked.</div>
    </div>
  </div>
</div>
