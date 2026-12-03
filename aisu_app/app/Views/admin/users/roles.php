<?php /** @var array $user, $roles, $states, $districts, $assignments, $errors */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Roles &amp; scope</h1>
    <p class="small text-muted-2 mb-0"><?= e($user['name']) ?> · <?= e($user['email']) ?></p>
  </div>
  <div class="d-flex gap-1">
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/users/' . $user['id'] . '/edit') ?>"><i class="fa-solid fa-pen me-1"></i>Edit user</a>
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/users') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Users</a>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel">
      <div class="panel-head"><h2>Current assignments</h2></div>
      <?php if (!$assignments): ?>
        <p class="small text-muted-2 mb-0">No roles assigned. This user cannot access the admin portal.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-aisu">
            <thead><tr><th>Role</th><th>Level</th><th>Scope</th><th>Assigned</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($assignments as $assignment): ?>
                <tr>
                  <td><?= e($assignment['role_name']) ?><?= !empty($assignment['is_super']) ? ' <span class="badge badge-warning">Super</span>' : '' ?></td>
                  <td><?= e(humanise((string) $assignment['level'])) ?></td>
                  <td>
                    <?= $assignment['state_name'] ? e($assignment['state_name']) : 'National' ?>
                    <?= $assignment['district_name'] ? ' · ' . e($assignment['district_name']) : '' ?>
                  </td>
                  <td><?= e(fmt_date($assignment['assigned_at'])) ?></td>
                  <td class="text-end">
                    <form class="d-inline" method="post" action="<?= url('admin/users/' . $user['id'] . '/roles/' . $assignment['id'] . '/delete') ?>" data-confirm="Remove this role from the user?">
                      <?= csrf_field() ?>
                      <button class="btn btn-sm btn-outline-navy text-danger" type="submit"><i class="fa-regular fa-trash-can"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="panel">
      <div class="panel-head"><h2>Assign a role</h2></div>
      <form method="post" action="<?= url('admin/users/' . $user['id'] . '/roles') ?>" data-once>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="role_id">Role</label>
          <select class="form-select" id="role_id" name="role_id" required>
            <option value="">Select role</option>
            <?php foreach ($roles as $role): ?>
              <option value="<?= (int) $role['id'] ?>" data-level="<?= attr((string) $role['level']) ?>"><?= e($role['name']) ?> (<?= e(humanise((string) $role['level'])) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3" id="state-wrap" hidden>
          <label class="form-label" for="state_id">State / UT</label>
          <select class="form-select" id="state_id" name="state_id">
            <option value="">Select state</option>
            <?php foreach ($states as $state): ?>
              <option value="<?= (int) $state['id'] ?>"><?= e($state['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3" id="district-wrap" hidden>
          <label class="form-label" for="district_id">District</label>
          <select class="form-select" id="district_id" name="district_id">
            <option value="">Select district</option>
            <?php foreach ($districts as $district): ?>
              <option value="<?= (int) $district['id'] ?>" data-state="<?= (int) $district['state_id'] ?>"><?= e($district['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <p class="form-text">State roles need a state. District roles need a state and a district so the right team sees routed complaints. Set the user's type to <strong>Admin</strong> or <strong>Department</strong> so they can sign in to the admin portal.</p>
        <button class="btn btn-brand w-100" type="submit">Assign role</button>
      </form>
    </div>
  </div>
</div>
<script>
(function () {
  const role = document.getElementById('role_id');
  const stateWrap = document.getElementById('state-wrap');
  const districtWrap = document.getElementById('district-wrap');
  const state = document.getElementById('state_id');
  const district = document.getElementById('district_id');
  if (!role || !stateWrap || !districtWrap || !state || !district) return;
  const sync = () => {
    const level = role.selectedOptions[0]?.dataset.level || '';
    stateWrap.hidden = !(level === 'state' || level === 'district');
    districtWrap.hidden = level !== 'district';
    Array.from(district.options).forEach((option) => {
      if (!option.value) return;
      const match = !state.value || option.dataset.state === state.value;
      option.hidden = !match;
      option.disabled = !match;
    });
    if (district.selectedOptions[0] && district.selectedOptions[0].disabled) district.value = '';
  };
  role.addEventListener('change', sync);
  state.addEventListener('change', sync);
  sync();
})();
</script>
