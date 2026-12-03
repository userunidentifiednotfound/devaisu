<?php /** @var array $categories, $states, $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Collective voice</span>
    <h1>File a Petition</h1>
    <p>Raise a matter that affects students collectively. Add specific demands and proof photos; supporters can back an existing petition.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('petitions') ?>">Petitions</a><span>/</span><span>File</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <form class="form-card" method="post" action="<?= url('petitions') ?>" enctype="multipart/form-data" data-once>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label required" for="title">Petition title</label>
              <input class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" id="title" name="title" maxlength="190" value="<?= attr(old('title')) ?>" placeholder="e.g. Restore the suspended student bus service" required>
              <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
            </div>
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
              <label class="form-label" for="state_id">State / UT</label>
              <select class="form-select" id="state_id" name="state_id">
                <option value="">Select state</option>
                <?php foreach ($states as $state): ?>
                  <option value="<?= (int) $state['id'] ?>" <?= (string) old('state_id') === (string) $state['id'] ? 'selected' : '' ?>><?= e($state['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="institution_name">Institution / department</label>
              <input class="form-control" id="institution_name" name="institution_name" value="<?= attr(old('institution_name')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label required" for="description">Background</label>
              <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="5" required placeholder="Explain the issue, who it affects and what has already been tried."><?= e(old('description')) ?></textarea>
              <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
            </div>
          </div>

          <div class="form-section-title">Demands</div>
          <p class="small text-muted-2">Add one specific, actionable demand per row (up to 10).</p>
          <div id="demand-rows">
            <?php $oldDemands = old('demands', []); if (!is_array($oldDemands) || $oldDemands === []) { $oldDemands = ['']; } ?>
            <?php foreach (array_values($oldDemands) as $i => $demand): ?>
              <div class="input-group mb-2 demand-row">
                <span class="input-group-text"><?= $i + 1 ?></span>
                <input class="form-control" name="demands[]" maxlength="300" value="<?= attr((string) $demand) ?>" placeholder="What should change?">
                <button class="btn btn-outline-navy remove-demand" type="button" aria-label="Remove demand">×</button>
              </div>
            <?php endforeach; ?>
          </div>
          <button class="btn btn-sm btn-outline-navy" type="button" id="add-demand"><i class="fa-solid fa-plus me-1"></i>Add another demand</button>
          <?php if (isset($errors['demands'])): ?><div class="text-danger small mt-2"><?= e($errors['demands']) ?></div><?php endif; ?>

          <div class="form-section-title">Proof photos</div>
          <label class="form-label" for="photos">Photos (optional, up to 3, each under 1 MB)</label>
          <input class="form-control <?= isset($errors['photos']) ? 'is-invalid' : '' ?>" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
          <?php if (isset($errors['photos'])): ?><div class="invalid-feedback d-block"><?= e($errors['photos']) ?></div><?php endif; ?>
          <div class="form-text" id="photo-status">Large photos are compressed in your browser before upload. The server also rejects anything over 1 MB.</div>

          <div class="form-section-title">Your details</div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" value="1" id="is_anonymous" name="is_anonymous" <?= old('is_anonymous') ? 'checked' : '' ?>>
            <label class="form-check-label small" for="is_anonymous">File anonymously (no status e-mails)</label>
          </div>
          <div class="row g-3" id="petitioner-fields">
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
            <label class="form-check-label small" for="declaration">I confirm this petition and its proof are genuine.</label>
            <?php if (isset($errors['declaration'])): ?><div class="invalid-feedback"><?= e($errors['declaration']) ?></div><?php endif; ?>
          </div>
          <button class="btn btn-brand btn-lg mt-4" type="submit">File petition</button>
        </form>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <h2 class="h6">How petitions work</h2>
          <ul class="timeline mt-3">
            <li><strong>Filed</strong><span>You get a reference number and a public page.</span></li>
            <li><strong>Supported</strong><span>Students back the petition from its page.</span></li>
            <li><strong>Reviewed</strong><span>The national office and the concerned state team review it.</span></li>
            <li><strong>Action</strong><span>Every status change is recorded and e-mailed to you.</span></li>
          </ul>
          <a class="btn btn-outline-navy w-100 mt-2" href="<?= url('petitions') ?>">Browse petitions</a>
        </div>
        <div class="panel mt-4" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <h3 style="font-size:.9rem">Proof photos</h3>
          <p class="small mb-0">Photos are compressed in your browser to stay under 1 MB, then stored privately on the server. They are visible only to authorised staff.</p>
        </div>
      </aside>
    </div>
  </div>
</section>
<script>
(function () {
  const rows = document.getElementById('demand-rows');
  const add = document.getElementById('add-demand');
  if (rows && add) {
    const renumber = () => {
      rows.querySelectorAll('.demand-row').forEach((row, index) => {
        const badge = row.querySelector('.input-group-text');
        if (badge) badge.textContent = String(index + 1);
      });
    };
    add.addEventListener('click', () => {
      if (rows.querySelectorAll('.demand-row').length >= 10) return;
      const row = document.createElement('div');
      row.className = 'input-group mb-2 demand-row';
      row.innerHTML = '<span class="input-group-text"></span><input class="form-control" name="demands[]" maxlength="300" placeholder="What should change?"><button class="btn btn-outline-navy remove-demand" type="button" aria-label="Remove demand">×</button>';
      rows.appendChild(row);
      renumber();
    });
    rows.addEventListener('click', (event) => {
      const button = event.target.closest('.remove-demand');
      if (!button) return;
      if (rows.querySelectorAll('.demand-row').length === 1) {
        button.parentElement.querySelector('input').value = '';
        return;
      }
      button.parentElement.remove();
      renumber();
    });
  }

  const input = document.getElementById('photos');
  const status = document.getElementById('photo-status');
  if (!input || !status) return;
  const compress = (file) => new Promise((resolve) => {
    if (file.size <= 1048576 || !file.type.startsWith('image/')) return resolve(file);
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      URL.revokeObjectURL(url);
      const max = 1800;
      const scale = Math.min(1, max / Math.max(img.width, img.height));
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(img.width * scale));
      canvas.height = Math.max(1, Math.round(img.height * scale));
      const ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      let quality = 0.86;
      const next = () => canvas.toBlob((blob) => {
        if (!blob) {
          resolve(file);
          return;
        }
        if (blob.size <= 1048576 || quality <= 0.4) {
          resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
        } else {
          quality -= 0.1;
          next();
        }
      }, 'image/jpeg', quality);
      next();
    };
    img.onerror = () => resolve(file);
    img.src = url;
  });
  input.addEventListener('change', async () => {
    const files = Array.from(input.files || []);
    if (files.length > 3) {
      status.textContent = 'Choose at most three photos.';
      input.value = '';
      return;
    }
    status.textContent = 'Compressing photos…';
    const output = [];
    for (const file of files) {
      output.push(await compress(file));
    }
    const transfer = new DataTransfer();
    output.forEach((file) => transfer.items.add(file));
    input.files = transfer.files;
    const oversized = output.filter((file) => file.size > 1048576);
    status.textContent = oversized.length
      ? 'One or more photos are still over 1 MB. Choose smaller photos.'
      : 'Ready: ' + output.length + ' photo(s), each under 1 MB.';
  });
})();
</script>
