<?php /** @var array $states, $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Institutions</span>
    <h1>Institutional Affiliation</h1>
    <p>Formal affiliation for colleges, universities and institutes. Requests are reviewed against documented criteria.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('join') ?>">Join</a><span>/</span><span>Affiliation</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <form class="form-card" method="post" action="<?= url('join/affiliation') ?>" enctype="multipart/form-data" data-once>
          <?= csrf_field() ?>
          <div class="form-section-title">Institution</div>
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label required" for="institution_name">Institution name</label>
              <input class="form-control <?= isset($errors['institution_name']) ? 'is-invalid' : '' ?>" id="institution_name" name="institution_name" value="<?= attr(old('institution_name')) ?>" required>
              <?php if (isset($errors['institution_name'])): ?><div class="invalid-feedback"><?= e($errors['institution_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="institution_type">Institution type</label>
              <select class="form-select" id="institution_type" name="institution_type">
                <?php foreach (['college', 'university', 'school', 'institute'] as $type): ?>
                  <option value="<?= $type ?>" <?= old('institution_type') === $type ? 'selected' : '' ?>><?= ucfirst($type) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="state_id">State / UT</label>
              <select class="form-select <?= isset($errors['state_id']) ? 'is-invalid' : '' ?>" id="state_id" name="state_id" required>
                <option value="">Select state</option>
                <?php foreach ($states as $state): ?>
                  <option value="<?= (int) $state['id'] ?>" <?= (string) old('state_id') === (string) $state['id'] ? 'selected' : '' ?>><?= e($state['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors['state_id'])): ?><div class="invalid-feedback"><?= e($errors['state_id']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="pincode">PIN code</label>
              <input class="form-control <?= isset($errors['pincode']) ? 'is-invalid' : '' ?>" id="pincode" name="pincode" inputmode="numeric" value="<?= attr(old('pincode')) ?>">
              <?php if (isset($errors['pincode'])): ?><div class="invalid-feedback"><?= e($errors['pincode']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="address">Address</label>
              <textarea class="form-control" id="address" name="address" rows="2"><?= e(old('address')) ?></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="established_year">Established year</label>
              <input class="form-control" type="number" id="established_year" name="established_year" min="1900" max="<?= date('Y') ?>" value="<?= attr(old('established_year')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="student_count">Number of students</label>
              <input class="form-control" type="number" id="student_count" name="student_count" min="0" value="<?= attr(old('student_count')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="website">Website</label>
              <input class="form-control" id="website" name="website" value="<?= attr(old('website')) ?>" placeholder="https://…">
            </div>
          </div>

          <div class="form-section-title">Authorised contact</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="principal_name">Principal / Director</label>
              <input class="form-control" id="principal_name" name="principal_name" value="<?= attr(old('principal_name')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="contact_person">Nodal contact person</label>
              <input class="form-control <?= isset($errors['contact_person']) ? 'is-invalid' : '' ?>" id="contact_person" name="contact_person" value="<?= attr(old('contact_person')) ?>" required>
              <?php if (isset($errors['contact_person'])): ?><div class="invalid-feedback"><?= e($errors['contact_person']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="designation">Designation</label>
              <input class="form-control" id="designation" name="designation" value="<?= attr(old('designation')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="email">E-mail</label>
              <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
              <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="mobile">Mobile</label>
              <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" inputmode="numeric" value="<?= attr(old('mobile')) ?>" required>
              <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="document">Supporting document (PDF, max 5 MB)</label>
              <input class="form-control <?= isset($errors['document']) ? 'is-invalid' : '' ?>" type="file" id="document" name="document" accept=".pdf">
              <?php if (isset($errors['document'])): ?><div class="invalid-feedback"><?= e($errors['document']) ?></div><?php endif; ?>
            </div>
          </div>
          <button class="btn btn-brand btn-lg mt-4" type="submit">Submit affiliation request</button>
        </form>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <h2 class="h6">Affiliation benefits</h2>
          <ul class="small text-muted-2">
            <li>A FIYAOA affiliation number</li>
            <li>Named nodal officer listing</li>
            <li>Priority access to national competitions and internships</li>
            <li>Joint campus programmes</li>
          </ul>
          <div class="note">Requests are reviewed by the national office. Incomplete requests are returned with reasons.</div>
        </div>
      </aside>
    </div>
  </div>
</section>
