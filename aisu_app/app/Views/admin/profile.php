<?php /** @var array $user, $roles, $errors */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">My Profile</h1>
    <p class="small text-muted-2 mb-0"><?= e($user['email']) ?> · <?= e(humanise($user['user_type'])) ?></p>
  </div>
</div>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="panel">
      <form method="post" action="<?= url('admin/profile') ?>" data-once>
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label required" for="name">Name</label>
            <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= attr(old('name', $user['name'])) ?>" required>
            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="mobile">Mobile</label>
            <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" value="<?= attr(old('mobile', $user['mobile'])) ?>" inputmode="numeric">
            <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="password">New password</label>
            <input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="new-password">
            <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="password_confirmation">Confirm new password</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
          </div>
        </div>
        <p class="form-text mt-2">Leave password blank to keep the current one. Minimum 8 characters with a letter and a number.</p>
        <button class="btn btn-brand mt-3" type="submit">Save profile</button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <h2 class="h6">Assigned roles</h2>
      <?php if (!$roles): ?><p class="small text-muted-2 mb-0">No roles assigned. Contact a national administrator.</p><?php else: ?>
        <ul class="list-unstyled small mb-0">
          <?php foreach ($roles as $role): ?>
            <li class="d-flex justify-content-between py-2 border-bottom">
              <span><?= e($role['name']) ?><br><small class="text-muted-2"><?= e(humanise($role['level'])) ?></small></span>
              <?php if ((int) $role['is_super'] === 1): ?><span class="badge badge-warning">Full access</span><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>
