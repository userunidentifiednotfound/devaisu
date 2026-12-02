<?php /** @var array $errors; @var string $token */ ?>
<section class="auth-wrap">
  <div class="container">
    <div class="auth-card" style="max-width:480px">
      <h1>Choose a new password</h1>
      <p class="small text-muted-2 mb-4">This link can be used once and expires 60 minutes after it was requested.</p>
      <form method="post" action="<?= url('reset-password') ?>" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= attr($token) ?>">
        <div class="mb-3">
          <label class="form-label required" for="password">New password</label>
          <input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="new-password" required>
          <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label required" for="password_confirmation">Confirm new password</label>
          <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <p class="form-text">At least 8 characters, including a letter and a number.</p>
        <button class="btn btn-brand w-100" type="submit">Update password</button>
      </form>
    </div>
  </div>
</section>
