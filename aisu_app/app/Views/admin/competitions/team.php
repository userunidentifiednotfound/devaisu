<?php /** @var array $competition, $states, $errors */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Create Team</h1>
    <p class="small text-muted-2 mb-0"><?= e($competition['title']) ?> · the captain is the contact for this team.</p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/competitions/' . $competition['id'] . '/manage') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Manage</a>
</div>

<div class="row justify-content-center">
  <div class="col-xl-8">
    <div class="panel">
      <form method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/teams') ?>" data-once>
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label required" for="team_name">Team name</label>
            <input class="form-control <?= isset($errors['team_name']) ? 'is-invalid' : '' ?>" id="team_name" name="team_name" value="<?= attr(old('team_name')) ?>" required>
            <?php if (isset($errors['team_name'])): ?><div class="invalid-feedback"><?= e($errors['team_name']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label required" for="participant_name">Captain / contact name</label>
            <input class="form-control <?= isset($errors['participant_name']) ? 'is-invalid' : '' ?>" id="participant_name" name="participant_name" value="<?= attr(old('participant_name')) ?>" required>
            <?php if (isset($errors['participant_name'])): ?><div class="invalid-feedback"><?= e($errors['participant_name']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label required" for="email">E-mail</label>
            <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= attr(old('email')) ?>" required>
            <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="mobile">Mobile</label>
            <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" inputmode="numeric" value="<?= attr(old('mobile')) ?>">
            <?php if (isset($errors['mobile'])): ?><div class="invalid-feedback"><?= e($errors['mobile']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="institution_name">Institution</label>
            <input class="form-control" id="institution_name" name="institution_name" value="<?= attr(old('institution_name')) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="category">Category</label>
            <input class="form-control" id="category" name="category" value="<?= attr(old('category')) ?>">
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
            <label class="form-label" for="district_id">District ID (optional)</label>
            <input class="form-control" type="number" id="district_id" name="district_id" value="<?= attr(old('district_id')) ?>">
          </div>
        </div>
        <button class="btn btn-brand mt-4" type="submit">Register team</button>
      </form>
    </div>
  </div>
</div>
