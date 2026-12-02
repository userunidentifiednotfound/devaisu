<?php /** @var array $user, $states, $errors */ ?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="dash-panel">
      <h2 class="h6 mb-3">Profile details</h2>
      <form method="post" action="<?= url('dashboard/profile') ?>" data-once>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label required" for="name">Full name</label>
          <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= attr(old('name', $user['name'])) ?>" required>
          <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label">E-mail</label>
          <input class="form-control" value="<?= attr($user['email']) ?>" disabled>
          <div class="form-text">Contact the national office to change your registered e-mail.</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="mobile">Mobile</label>
          <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" value="<?= attr(old('mobile', $user['mobile'])) ?>" inputmode="numeric">
          <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="state_id">State</label>
            <select class="form-select" id="state_id" name="state_id">
              <option value="">Select state</option>
              <?php foreach ($states as $state): ?>
                <option value="<?= (int) $state['id'] ?>" <?= (string) ($user['state_id'] ?? '') === (string) $state['id'] ? 'selected' : '' ?>><?= e($state['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="designation">Designation / role interest</label>
            <input class="form-control" id="designation" name="designation" value="<?= attr(old('designation', $user['designation'])) ?>">
          </div>
        </div>
        <button class="btn btn-brand mt-4" type="submit">Save changes</button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="dash-panel">
      <h2 class="h6">Account</h2>
      <ul class="list-unstyled small mb-0">
        <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Account type</span><strong><?= e(humanise($user['user_type'])) ?></strong></li>
        <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Member code</span><strong class="mono"><?= e($user['member_code'] ?: '—') ?></strong></li>
        <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Status</span><span class="badge <?= status_class($user['status']) ?>"><?= e(humanise($user['status'])) ?></span></li>
        <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Last sign-in</span><strong><?= e(fmt_datetime($user['last_login_at'])) ?></strong></li>
      </ul>
      <div class="divider my-3"></div>
      <a class="btn btn-outline-navy btn-sm w-100" href="<?= url('forgot-password') ?>">Change password by e-mail link</a>
      <p class="form-text mt-2 mb-0">Password changes require a one-time e-mail link so that no password is ever transmitted in plain text.</p>
    </div>
  </div>
</div>
