<?php /** @var array $categories, $states, $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Student welfare</span>
    <h1>File a Complaint</h1>
    <p><?= e(content('complaints_intro', 'Every complaint is handled confidentially. Anonymous complaints are accepted; add an e-mail if you want status updates.')) ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Complaints</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <form class="form-card" method="post" action="<?= url('complaints') ?>" enctype="multipart/form-data" data-once>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required" for="category">Category</label>
              <select class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>" id="category" name="category" required>
                <option value="">Select a category</option>
                <?php foreach ($categories as $value => $label): ?>
                  <option value="<?= $value ?>" <?= old('category') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors['category'])): ?><div class="invalid-feedback"><?= e($errors['category']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="priority">Urgency</label>
              <select class="form-select" id="priority" name="priority">
                <?php foreach (['normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent (safety risk)'] as $value => $label): ?>
                  <option value="<?= $value ?>" <?= old('priority') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label required" for="subject">Subject</label>
              <input class="form-control <?= isset($errors['subject']) ? 'is-invalid' : '' ?>" id="subject" name="subject" maxlength="190" value="<?= attr(old('subject')) ?>" required>
              <?php if (isset($errors['subject'])): ?><div class="invalid-feedback"><?= e($errors['subject']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label required" for="description">What happened?</label>
              <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="6" required placeholder="Include dates, names of officials involved and any steps already taken."><?= e(old('description')) ?></textarea>
              <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="state_id">State / UT</label>
              <select class="form-select" id="state_id" name="state_id">
                <option value="">Select state</option>
                <?php foreach ($states as $state): ?>
                  <option value="<?= (int) $state['id'] ?>" <?= (string) old('state_id') === (string) $state['id'] ? 'selected' : '' ?>><?= e($state['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="institution_name">Institution</label>
              <input class="form-control" id="institution_name" name="institution_name" value="<?= attr(old('institution_name')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label" for="attachment">Attachment (PDF/image, max 5 MB)</label>
              <input class="form-control" type="file" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
              <?php if (isset($errors['attachment'])): ?><div class="invalid-feedback d-block"><?= e($errors['attachment']) ?></div><?php endif; ?>
            </div>
          </div>

          <div class="form-section-title">Your details</div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" value="1" id="is_anonymous" name="is_anonymous" <?= old('is_anonymous') ? 'checked' : '' ?>>
            <label class="form-check-label small" for="is_anonymous">Submit anonymously (you will not receive status updates)</label>
          </div>
          <div class="row g-3" id="complainant-fields">
            <div class="col-md-4">
              <label class="form-label" for="name">Name</label>
              <input class="form-control" id="name" name="name" value="<?= attr(old('name')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="email">E-mail</label>
              <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>">
              <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="mobile">Mobile</label>
              <input class="form-control" id="mobile" name="mobile" inputmode="numeric" value="<?= attr(old('mobile')) ?>">
            </div>
          </div>

          <div class="form-check mt-4">
            <input class="form-check-input <?= isset($errors['declaration']) ? 'is-invalid' : '' ?>" type="checkbox" value="1" id="declaration" name="declaration" required>
            <label class="form-check-label small" for="declaration">I confirm this complaint is made in good faith and the information is accurate.</label>
            <?php if (isset($errors['declaration'])): ?><div class="invalid-feedback"><?= e($errors['declaration']) ?></div><?php endif; ?>
          </div>
          <button class="btn btn-brand btn-lg mt-4" type="submit">Submit complaint</button>
        </form>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <h2 class="h6">How complaints are handled</h2>
          <ul class="timeline mt-3">
            <li><strong>Registered</strong><span>You receive a reference number (for example AISU-7K2M9P).</span></li>
            <li><strong>Assigned</strong><span>A named officer reviews and prioritises the case.</span></li>
            <li><strong>Action</strong><span>Every action is recorded. Safety-related cases are escalated first.</span></li>
            <li><strong>Resolved</strong><span>Resolution notes are shared with you.</span></li>
          </ul>
          <a class="btn btn-outline-navy w-100 mt-2" href="<?= url('complaints/track') ?>">Track an existing complaint</a>
        </div>
        <div class="panel mt-4" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <h3 style="font-size:.9rem">Confidentiality</h3>
          <p class="small mb-0">Complaint content is visible only to authorised staff. Attachments are stored privately, outside the public website.</p>
        </div>
      </aside>
    </div>
  </div>
</section>
