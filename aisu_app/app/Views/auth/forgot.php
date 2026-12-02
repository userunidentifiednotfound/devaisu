<?php /** @var array $errors */ ?>
<section class="auth-wrap">
  <div class="container">
    <div class="auth-card" style="max-width:480px">
      <h1>Reset your password</h1>
      <p class="small text-muted-2 mb-4">Enter the e-mail address on your account. If it is registered, we will send a single-use reset link that expires in 60 minutes.</p>
      <form method="post" action="<?= url('forgot-password') ?>" data-once>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label required" for="email">E-mail address</label>
          <input class="form-control" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" autocomplete="email" required autofocus>
        </div>
        <button class="btn btn-brand w-100" type="submit">Send reset link</button>
      </form>
      <p class="small text-muted-2 mt-4 mb-0"><a href="<?= url('login') ?>">Back to sign in</a></p>
    </div>
  </div>
</section>
