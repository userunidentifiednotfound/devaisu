<?php /** @var array $competition, $states, $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Registration</span>
    <h1><?= e($competition['title']) ?></h1>
    <p>Complete the form below. Your registration number will be issued immediately and sent by e-mail.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('competitions') ?>">Competitions</a><span>/</span><span>Register</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>
        <form class="form-card" method="post" action="<?= url('competitions/' . $competition['slug'] . '/register') ?>" data-once>
          <?= csrf_field() ?>
          <h2 class="h5 mb-3">Participant details</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required" for="participant_name">Full name</label>
              <input class="form-control <?= isset($errors['participant_name']) ? 'is-invalid' : '' ?>" id="participant_name" name="participant_name" value="<?= attr(old('participant_name')) ?>" required>
              <?php if (isset($errors['participant_name'])): ?><div class="invalid-feedback"><?= e($errors['participant_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="email">E-mail</label>
              <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
              <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="mobile">Mobile number</label>
              <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" value="<?= attr(old('mobile')) ?>" inputmode="numeric" required>
              <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="institution_name">Institution</label>
              <input class="form-control <?= isset($errors['institution_name']) ? 'is-invalid' : '' ?>" id="institution_name" name="institution_name" value="<?= attr(old('institution_name')) ?>" required>
              <?php if (isset($errors['institution_name'])): ?><div class="invalid-feedback"><?= e($errors['institution_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="state_id">State</label>
              <select class="form-select" id="state_id" name="state_id">
                <option value="">Select state</option>
                <?php foreach ($states as $state): ?>
                  <option value="<?= (int) $state['id'] ?>" <?= (string) old('state_id') === (string) $state['id'] ? 'selected' : '' ?>><?= e($state['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="category">Category</label>
              <input class="form-control" id="category" name="category" value="<?= attr(old('category')) ?>" placeholder="e.g. Essay, Quiz, Debate">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="team_name">Team name (if applicable)</label>
              <input class="form-control" id="team_name" name="team_name" value="<?= attr(old('team_name')) ?>">
            </div>
          </div>
          <div class="note mt-4">By registering you confirm that the details are accurate and that you accept the competition rules.</div>
          <button class="btn btn-brand btn-lg mt-4" type="submit">Confirm registration</button>
        </form>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <h2 class="h6">Competition summary</h2>
          <ul class="list-unstyled small mb-0">
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Date</span><strong><?= e(fmt_date($competition['start_date'])) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Mode</span><strong><?= e(humanise($competition['mode'])) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Fee</span><strong><?= (float) $competition['fee'] > 0 ? e(money($competition['fee'])) : 'Free' ?></strong></li>
            <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Deadline</span><strong><?= e(fmt_datetime($competition['registration_deadline'])) ?></strong></li>
          </ul>
        </div>
      </aside>
    </div>
  </div>
</section>
