<?php /** @var array $competition, $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Entry submission</span>
    <h1><?= e($competition['title']) ?></h1>
    <p>Submit your entry using the registration number and e-mail address you registered with.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('competitions') ?>">Competitions</a><span>/</span><span>Submit</span></div>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:820px">
    <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>
    <form class="form-card" method="post" action="<?= url('competitions/' . $competition['slug'] . '/submit') ?>" enctype="multipart/form-data" data-once>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label required" for="registration_no">Registration number</label>
          <input class="form-control <?= isset($errors['registration_no']) ? 'is-invalid' : '' ?>" id="registration_no" name="registration_no" value="<?= attr(old('registration_no')) ?>" required>
          <?php if (isset($errors['registration_no'])): ?><div class="invalid-feedback"><?= e($errors['registration_no']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label required" for="email">Registered e-mail</label>
          <input class="form-control" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
        </div>
        <div class="col-12">
          <label class="form-label required" for="title">Entry title</label>
          <input class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" id="title" name="title" value="<?= attr(old('title')) ?>" required>
          <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
        </div>
        <div class="col-12">
          <label class="form-label" for="description">Description</label>
          <textarea class="form-control" id="description" name="description" rows="5"><?= e(old('description')) ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="link">Link to your entry</label>
          <input class="form-control" id="link" name="link" value="<?= attr(old('link')) ?>" placeholder="https://…">
          <div class="form-text">If your file is larger than 5 MB, upload it to Google Drive (or a similar service), set sharing to “Anyone with the link”, and paste the link here.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="file">Upload entry (PDF/image, max 5 MB)</label>
          <input class="form-control <?= isset($errors['file']) ? 'is-invalid' : '' ?>" type="file" id="file" name="file" accept=".pdf,.jpg,.jpeg,.png">
          <div class="form-text">Attach a file up to 5 MB, or provide a link instead.</div>
          <?php if (isset($errors['file'])): ?><div class="invalid-feedback"><?= e($errors['file']) ?></div><?php endif; ?>
        </div>
      </div>
      <div class="note mt-4">Entries are stored privately and shared only with assigned evaluators. Late submissions are not accepted after the competition closes.</div>
      <button class="btn btn-brand mt-4" type="submit">Submit entry</button>
    </form>
  </div>
</section>
