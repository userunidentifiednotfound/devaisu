<?php /** @var array $def, $row, $errors; @var string $slug, $action */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title"><?= e($title) ?></h1>
    <p class="small text-muted-2 mb-0"><?= e($def['title']) ?><?= !empty($row['id']) ? ' · #' . (int) $row['id'] : '' ?></p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/' . $slug) ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Back</a>
</div>

<div class="panel">
  <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>
  <form method="post" action="<?= $action ?>" enctype="multipart/form-data" data-once>
    <?= csrf_field() ?>
    <div class="row g-3">
      <?php foreach ($def['fields'] ?? [] as $field): ?>
        <?php
        $name = $field['name'];
        $type = $field['type'] ?? 'text';
        $value = old($name, $row[$name] ?? '');
        $error = $errors[$name] ?? null;
        $span = (int) ($field['span'] ?? 1) === 2 ? 'col-12' : 'col-md-6';
        $options = [];
        if (isset($field['options'])) {
            $options = is_callable($field['options']) ? $field['options']() : $field['options'];
        }
        ?>
        <div class="<?= $span ?>">
          <label class="form-label <?= !empty($field['required']) ? 'required' : '' ?>" for="field-<?= attr($name) ?>"><?= e($field['label']) ?></label>

          <?php if ($type === 'textarea'): ?>
            <textarea class="form-control <?= $error ? 'is-invalid' : '' ?>" id="field-<?= attr($name) ?>" name="<?= attr($name) ?>" rows="<?= (int) ($field['rows'] ?? 3) ?>" <?= !empty($field['required']) ? 'required' : '' ?>><?= e((string) $value) ?></textarea>
          <?php elseif ($type === 'select'): ?>
            <select class="form-select <?= $error ? 'is-invalid' : '' ?>" id="field-<?= attr($name) ?>" name="<?= attr($name) ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
              <option value="">— Select —</option>
              <?php $isList = array_is_list($options); ?>
              <?php foreach ($options as $optionValue => $optionLabel): ?>
                <?php
                if ($isList) {
                    $val = $optionLabel;
                    $labelText = humanise((string) $optionLabel);
                } else {
                    $val = $optionValue;
                    $labelText = (string) $optionLabel;
                }
                ?>
                <option value="<?= attr((string) $val) ?>" <?= (string) $value === (string) $val ? 'selected' : '' ?>><?= e($labelText) ?></option>
              <?php endforeach; ?>
            </select>
          <?php elseif ($type === 'checkbox'): ?>
            <div class="form-check mt-1">
              <input class="form-check-input" type="checkbox" value="1" id="field-<?= attr($name) ?>" name="<?= attr($name) ?>" <?= $value ? 'checked' : '' ?>>
              <label class="form-check-label small" for="field-<?= attr($name) ?>">Enabled</label>
            </div>
          <?php elseif ($type === 'image'): ?>
            <?php if (!empty($row[$name])): ?>
              <div class="mb-2"><img src="<?= upload_url((string) $row[$name]) ?>" alt="" height="64" style="border-radius:8px;object-fit:cover"></div>
            <?php endif; ?>
            <input class="form-control <?= $error ? 'is-invalid' : '' ?>" type="file" id="field-<?= attr($name) ?>" name="<?= attr($name) ?>" accept=".jpg,.jpeg,.png,.webp">
          <?php elseif ($type === 'datetime'): ?>
            <input class="form-control <?= $error ? 'is-invalid' : '' ?>" type="datetime-local" id="field-<?= attr($name) ?>" name="<?= attr($name) ?>" value="<?= attr($value ? date('Y-m-d\TH:i', strtotime((string) $value)) : '') ?>">
          <?php elseif ($type === 'password'): ?>
            <input class="form-control <?= $error ? 'is-invalid' : '' ?>" type="password" id="field-<?= attr($name) ?>" name="<?= attr($name) ?>" autocomplete="new-password" <?= empty($row['id']) ? 'required' : '' ?>>
          <?php else: ?>
            <input class="form-control <?= $error ? 'is-invalid' : '' ?>" type="<?= attr($type === 'tel' ? 'tel' : (in_array($type, ['email', 'number', 'date'], true) ? $type : 'text')) ?>" id="field-<?= attr($name) ?>" name="<?= attr($name) ?>" value="<?= attr((string) $value) ?>" <?= !empty($field['required']) ? 'required' : '' ?> <?= $type === 'number' ? 'step="any"' : '' ?>>
          <?php endif; ?>

          <?php if ($error): ?><div class="invalid-feedback d-block"><?= e($error) ?></div><?php endif; ?>
          <?php if (!empty($field['help'])): ?><div class="form-text"><?= e($field['help']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="d-flex gap-2 mt-4">
      <button class="btn btn-brand" type="submit"><?= empty($row['id']) ? 'Create' : 'Save changes' ?></button>
      <a class="btn btn-outline-navy" href="<?= url('admin/' . $slug) ?>">Cancel</a>
    </div>
  </form>
</div>

<?php if (in_array('slug', array_keys($def['fields'] ?? []), true) === false && !empty($row['id'])): ?>
  <p class="small text-muted-2 mt-3">Record created <?= e(fmt_datetime($row['created_at'] ?? null)) ?><?= !empty($row['updated_at']) ? ' · last updated ' . e(fmt_datetime($row['updated_at'])) : '' ?>.</p>
<?php endif; ?>
