<?php /** @var array $errors */ ?>
<section class="auth-wrap">
  <div class="container">
    <div class="auth-card" style="max-width:560px">
      <h1>Create an account</h1>
      <p class="small text-muted-2 mb-4">An account lets you track applications, submit innovation proposals and join quizzes. Membership is applied for separately.</p>
      <form method="post" action="<?= url('register') ?>" data-once>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label required" for="name">Full name</label>
          <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= attr(old('name')) ?>" autocomplete="name" required>
          <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label required" for="email">E-mail</label>
          <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" autocomplete="email" required>
          <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label required" for="mobile">Mobile number</label>
          <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" value="<?= attr(old('mobile')) ?>" inputmode="numeric" autocomplete="tel" required>
          <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label required" for="password">Password</label>
            <input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="new-password" required>
            <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label required" for="password_confirmation">Confirm password</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
          </div>
        </div>
        <p class="form-text mt-2">At least 8 characters, including a letter and a number.</p>
        <button class="btn btn-brand w-100 btn-lg mt-3" type="submit">Create account</button>
      </form>
      <p class="small text-muted-2 mt-4 mb-0">Already registered? <a href="<?= url('login') ?>">Sign in</a>. By creating an account you accept our code of conduct and privacy practices.</p>
    </div>
  </div>
</section>
