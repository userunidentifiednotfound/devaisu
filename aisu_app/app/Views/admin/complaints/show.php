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
