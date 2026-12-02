<?php /** @var array $states, $errors; @var string|int $fee; @var int $years */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Primary membership</span>
    <h1>Primary Membership Application</h1>
    <p>Valid for <?= (int) $years ?> years from approval. Fields marked * are required.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('join') ?>">Join</a><span>/</span><span>Primary</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>
        <form class="form-card" method="post" action="<?= url('join/primary') ?>" enctype="multipart/form-data" data-once>
          <?= csrf_field() ?>
          <div class="form-section-title">Personal details</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required" for="full_name">Full name (as on ID)</label>
              <input class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= attr(old('full_name')) ?>" required>
              <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="father_name">Father's name</label>
              <input class="form-control" id="father_name" name="father_name" value="<?= attr(old('father_name')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="mother_name">Mother's name</label>
              <input class="form-control" id="mother_name" name="mother_name" value="<?= attr(old('mother_name')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="dob">Date of birth</label>
              <input class="form-control <?= isset($errors['dob']) ? 'is-invalid' : '' ?>" type="date" id="dob" name="dob" value="<?= attr(old('dob')) ?>" max="<?= date('Y-m-d', strtotime('-14 years')) ?>" required>
              <?php if (isset($errors['dob'])): ?><div class="invalid-feedback"><?= e($errors['dob']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="gender">Gender</label>
              <select class="form-select <?= isset($errors['gender']) ? 'is-invalid' : '' ?>" id="gender" name="gender" required>
                <option value="">Select</option>
                <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label): ?>
                  <option value="<?= $value ?>" <?= old('gender') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors['gender'])): ?><div class="invalid-feedback"><?= e($errors['gender']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="category">Category</label>
              <select class="form-select" id="category" name="category">
                <option value="">Prefer not to say</option>
                <?php foreach (['General', 'OBC', 'SC', 'ST', 'EWS'] as $category): ?>
                  <option value="<?= $category ?>" <?= old('category') === $category ? 'selected' : '' ?>><?= $category ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-section-title">Contact & address</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required" for="email">E-mail</label>
              <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
              <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="mobile">Mobile number</label>
              <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" inputmode="numeric" value="<?= attr(old('mobile')) ?>" required>
              <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="alt_mobile">Alternate mobile</label>
              <input class="form-control" id="alt_mobile" name="alt_mobile" inputmode="numeric" value="<?= attr(old('alt_mobile')) ?>">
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
            <div class="col-12">
              <label class="form-label required" for="address">Full postal address</label>
              <textarea class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" id="address" name="address" rows="2" required><?= e(old('address')) ?></textarea>
              <?php if (isset($errors['address'])): ?><div class="invalid-feedback"><?= e($errors['address']) ?></div><?php endif; ?>
            </div>
          </div>

          <div class="form-section-title">Institution & interest</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required" for="institution_name">Institution name</label>
              <input class="form-control <?= isset($errors['institution_name']) ? 'is-invalid' : '' ?>" id="institution_name" name="institution_name" value="<?= attr(old('institution_name')) ?>" required>
              <?php if (isset($errors['institution_name'])): ?><div class="invalid-feedback"><?= e($errors['institution_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="course">Course / programme</label>
              <input class="form-control" id="course" name="course" value="<?= attr(old('course')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="student_id_no">Student / enrolment number</label>
              <input class="form-control" id="student_id_no" name="student_id_no" value="<?= attr(old('student_id_no')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="year_of_study">Year of study</label>
              <select class="form-select" id="year_of_study" name="year_of_study">
                <option value="">Select</option>
                <?php foreach (['1st year', '2nd year', '3rd year', '4th year', '5th year', 'Postgraduate', 'Other'] as $year): ?>
                  <option value="<?= $year ?>" <?= old('year_of_study') === $year ? 'selected' : '' ?>><?= $year ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="position_interested">Position of interest</label>
              <input class="form-control" id="position_interested" name="position_interested" value="<?= attr(old('position_interested')) ?>" placeholder="e.g. State coordinator">
            </div>
            <div class="col-12">
              <label class="form-label" for="motivation">Why do you want to join?</label>
              <textarea class="form-control" id="motivation" name="motivation" rows="3" maxlength="1500"><?= e(old('motivation')) ?></textarea>
            </div>
          </div>

          <div class="form-section-title">Documents</div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label" for="photo">Photograph</label>
              <input class="form-control <?= isset($errors['photo']) ? 'is-invalid' : '' ?>" type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png">
              <?php if (isset($errors['photo'])): ?><div class="invalid-feedback"><?= e($errors['photo']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="id_proof">Student ID / government ID</label>
              <input class="form-control <?= isset($errors['id_proof']) ? 'is-invalid' : '' ?>" type="file" id="id_proof" name="id_proof" accept=".pdf,.jpg,.jpeg,.png">
              <?php if (isset($errors['id_proof'])): ?><div class="invalid-feedback"><?= e($errors['id_proof']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="signature">Signature</label>
              <input class="form-control <?= isset($errors['signature']) ? 'is-invalid' : '' ?>" type="file" id="signature" name="signature" accept=".jpg,.jpeg,.png">
              <?php if (isset($errors['signature'])): ?><div class="invalid-feedback"><?= e($errors['signature']) ?></div><?php endif; ?>
            </div>
          </div>
          <p class="form-text mt-2">Documents are stored privately and are visible only to authorised reviewers. Maximum 3 MB each.</p>

          <div class="form-check mt-4">
            <input class="form-check-input <?= isset($errors['declaration']) ? 'is-invalid' : '' ?>" type="checkbox" value="1" id="declaration" name="declaration" required>
            <label class="form-check-label small" for="declaration">I declare that the information provided is true, and I accept the AISU code of conduct.</label>
            <?php if (isset($errors['declaration'])): ?><div class="invalid-feedback"><?= e($errors['declaration']) ?></div><?php endif; ?>
          </div>

          <button class="btn btn-brand btn-lg mt-4" type="submit">Submit application</button>
        </form>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <h2 class="h6">What happens next</h2>
          <ul class="timeline mt-3">
            <li><strong>Application received</strong><span>You get an application number by e-mail immediately.</span></li>
            <li><strong>Review</strong><span>An office bearer verifies your details and documents.</span></li>
            <li><strong>Decision</strong><span>Approval issues your AISU number and an activation link.</span></li>
          </ul>
          <div class="note">Fee: <?= e(money($fee)) ?> for <?= (int) $years ?> years, collected after approval. No payment is taken on this form.</div>
        </div>
      </aside>
    </div>
  </div>
</section>
