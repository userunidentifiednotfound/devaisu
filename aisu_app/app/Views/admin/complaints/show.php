<?php /** @var array $complaint, $actions, $staff, $statuses */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Complaint <?= e($complaint['reference_no']) ?></h1>
    <p class="small text-muted-2 mb-0">Filed <?= e(fmt_datetime($complaint['created_at'])) ?> · <?= $complaint['is_anonymous'] ? 'Anonymous' : e((string) $complaint['complainant_email']) ?></p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/complaints') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Back</a>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel">
      <div class="panel-head">
        <h2><?= e($complaint['subject']) ?></h2>
        <div class="d-flex gap-1"><span class="badge <?= status_class($complaint['status']) ?>"><?= e(humanise($complaint['status'])) ?></span><span class="badge badge-muted"><?= e(humanise($complaint['priority'])) ?></span></div>
      </div>
      <p class="small text-muted-2"><?= e(humanise($complaint['category'])) ?><?= $complaint['state_name'] ? ' · ' . e($complaint['state_name']) : '' ?><?= $complaint['institution_name'] ? ' · ' . e($complaint['institution_name']) : '' ?></p>
      <div class="article-body"><?= nl2br(e((string) $complaint['description'])) ?></div>
      <?php if ($complaint['attachment_path']): ?>
        <a class="btn btn-sm btn-outline-navy mt-3" href="<?= url('admin/applications/0/file/photo') ?>" hidden>attachment</a>
        <div class="note mt-3">An attachment was submitted and is stored privately at <span class="mono"><?= e(basename((string) $complaint['attachment_path'])) ?></span>. Open it from the server storage folder; it is not published on the website.</div>
      <?php endif; ?>
      <?php if ($complaint['resolution']): ?>
        <div class="alert alert-success mt-3 mb-0"><strong>Resolution:</strong><br><?= nl2br(e((string) $complaint['resolution'])) ?></div>
      <?php endif; ?>
      <div class="divider"></div>
      <h3 class="h6">Action history</h3>
      <?php if (!$actions): ?><p class="small text-muted-2 mb-0">No actions recorded yet.</p><?php else: ?>
        <ul class="timeline">
          <?php foreach ($actions as $action): ?>
            <li>
              <strong><?= e(humanise($action['action_type'])) ?><?= $action['new_status'] ? ' → ' . e(humanise($action['new_status'])) : '' ?><?= (int) $action['is_internal'] === 0 ? ' (shared)' : '' ?></strong>
              <span><?= e($action['user_name'] ?? 'System') ?> · <?= e(fmt_datetime($action['created_at'])) ?><?= $action['note'] ? ' — ' . e($action['note']) : '' ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-xl-5">
    <?php if ($isSuper): ?>
      <div class="panel mb-4">
        <div class="panel-head"><h2>Route to state office</h2></div>
        <?php if (empty($complaint['state_id'])): ?>
          <p class="small text-muted-2 mb-0">This complaint has no state selected. Edit it first to add a state.</p>
        <?php elseif (!$stateOfficers): ?>
          <p class="small text-muted-2 mb-0">No active state-level officers are assigned to <?= e((string) $complaint['state_name']) ?>. Add one under Users and Roles, then allocate.</p>
        <?php else: ?>
          <p class="small text-muted-2">National office allocates the case to a state-level officer, who then assigns a district team.</p>
          <form method="post" action="<?= url('admin/complaints/' . $complaint['id'] . '/allocate') ?>" data-once>
            <?= csrf_field() ?>
            <label class="form-label" for="state_assignee_id">State-level officer</label>
            <select class="form-select" id="state_assignee_id" name="state_assignee_id" required>
              <option value="">Select officer</option>
              <?php foreach ($stateOfficers as $officer): ?>
                <option value="<?= (int) $officer['id'] ?>" <?= (int) ($complaint['state_assignee_id'] ?? 0) === (int) $officer['id'] ? 'selected' : '' ?>><?= e($officer['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-brand w-100 mt-3" type="submit">Allocate to state</button>
          </form>
          <?php if ($stateAssignee): ?><p class="small text-muted-2 mt-2 mb-0">Currently with <strong><?= e($stateAssignee['name']) ?></strong> (state office)<?= $complaint['allocated_at'] ? ' since ' . e(fmt_datetime($complaint['allocated_at'])) : '' ?>.</p><?php endif; ?>
        <?php endif; ?>
      </div>
    <?php elseif ($stateAssignee): ?>
      <div class="panel mb-4">
        <div class="panel-head"><h2>State routing</h2></div>
        <p class="small text-muted-2 mb-0">Allocated to <strong><?= e($stateAssignee['name']) ?></strong><?= $complaint['allocated_at'] ? ' on ' . e(fmt_datetime($complaint['allocated_at'])) : '' ?>.</p>
      </div>
    <?php endif; ?>

    <?php if ($canAssignDistrict): ?>
      <div class="panel mb-4">
        <div class="panel-head"><h2>Assign district team</h2></div>
        <?php if (empty($complaint['state_id'])): ?>
          <p class="small text-muted-2 mb-0">Select a state on the complaint before assigning a district.</p>
        <?php elseif (!$districts): ?>
          <p class="small text-muted-2 mb-0">No districts are configured for <?= e((string) $complaint['state_name']) ?>.</p>
        <?php else: ?>
          <form method="post" action="<?= url('admin/complaints/' . $complaint['id'] . '/assign-district') ?>" data-once>
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label" for="district_id">District</label>
              <select class="form-select" id="district_id" name="district_id" required>
                <option value="">Select district</option>
                <?php foreach ($districts as $district): ?>
                  <option value="<?= (int) $district['id'] ?>" <?= (int) ($complaint['district_id'] ?? 0) === (int) $district['id'] ? 'selected' : '' ?>><?= e($district['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label" for="assigned_to">District member</label>
              <select class="form-select" id="assigned_to" name="assigned_to" required>
                <option value="">Select district member</option>
                <?php foreach ($districtOfficers as $officer): ?>
                  <option value="<?= (int) $officer['id'] ?>" data-district="<?= (int) $officer['district_id'] ?>" <?= (int) ($complaint['assigned_to'] ?? 0) === (int) $officer['id'] ? 'selected' : '' ?>><?= e($officer['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$districtOfficers): ?><div class="form-text">No district-level members found. Assign a district role to a user first.</div><?php endif; ?>
            </div>
            <button class="btn btn-brand w-100" type="submit">Assign to district</button>
          </form>
          <?php if ($assignedName): ?><p class="small text-muted-2 mt-2 mb-0">Currently assigned to <strong><?= e((string) $assignedName) ?></strong><?= $complaint['district_assigned_at'] ? ' since ' . e(fmt_datetime($complaint['district_assigned_at'])) : '' ?>.</p><?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="panel">
      <div class="panel-head"><h2>Update complaint</h2></div>
      <form method="post" action="<?= url('admin/complaints/' . $complaint['id']) ?>" data-once>
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
              <?php foreach ($statuses as $option): ?>
                <option value="<?= $option ?>" <?= $complaint['status'] === $option ? 'selected' : '' ?>><?= e(humanise($option)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label" for="priority">Priority</label>
            <select class="form-select" id="priority" name="priority">
              <?php foreach (['low', 'normal', 'high', 'urgent'] as $option): ?>
                <option value="<?= $option ?>" <?= $complaint['priority'] === $option ? 'selected' : '' ?>><?= e(humanise($option)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="assigned_to">Assign to</label>
            <select class="form-select" id="assigned_to" name="assigned_to">
              <option value="">Unassigned</option>
              <?php foreach ($staff as $member): ?>
                <option value="<?= (int) $member['id'] ?>" <?= (int) ($complaint['assigned_to'] ?? 0) === (int) $member['id'] ? 'selected' : '' ?>><?= e($member['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="note">Action note</label>
            <textarea class="form-control" id="note" name="note" rows="3" placeholder="What was done?"></textarea>
          </div>
          <div class="col-12">
            <label class="form-label" for="resolution">Resolution summary (required to resolve)</label>
            <textarea class="form-control" id="resolution" name="resolution" rows="3"><?= e((string) $complaint['resolution']) ?></textarea>
          </div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" value="1" id="is_internal" name="is_internal" checked>
              <label class="form-check-label small" for="is_internal">Internal note (not shown to the complainant)</label>
            </div>
          </div>
        </div>
        <button class="btn btn-brand w-100 mt-3" type="submit">Save update</button>
        <p class="form-text mt-2 mb-0">Status changes are e-mailed to the complainant when the note is shared and an e-mail address exists.</p>
      </form>
    </div>
  </div>
</div>
<script>
(function () {
  const district = document.getElementById('district_id');
  const officer = document.getElementById('assigned_to');
  if (!district || !officer) return;
  const filter = () => {
    const value = district.value;
    Array.from(officer.options).forEach((option) => {
      if (!option.value) return;
      const match = !value || option.dataset.district === value;
      option.hidden = !match;
      option.disabled = !match;
    });
    if (officer.selectedOptions[0] && officer.selectedOptions[0].disabled) officer.value = '';
  };
  district.addEventListener('change', filter);
  filter();
})();
</script>
