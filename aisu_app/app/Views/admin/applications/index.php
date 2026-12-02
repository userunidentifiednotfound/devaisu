<?php /** @var array $pager, $counts, $statuses; @var string $status, $type, $query */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Membership Applications</h1>
    <p class="small text-muted-2 mb-0"><?= number_format($pager['total']) ?> in view · review decisions are e-mailed and audited.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php foreach (['submitted' => 'New', 'under_review' => 'In review', 'additional_info' => 'Info needed', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label): ?>
      <a class="chip <?= $status === $key ? 'active' : '' ?>" href="<?= url('admin/applications?status=' . $key) ?>"><?= $label ?> <span class="text-muted-2">(<?= (int) ($counts[$key] ?? 0) ?>)</span></a>
    <?php endforeach; ?>
    <a class="chip <?= $status === '' ? 'active' : '' ?>" href="<?= url('admin/applications') ?>">All</a>
  </div>
</div>

<div class="panel mb-3">
  <form class="admin-filters" method="get" action="<?= url('admin/applications') ?>">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= attr($status) ?>"><?php endif; ?>
    <input class="form-control form-control-sm" style="max-width:300px" type="search" name="q" value="<?= attr($query) ?>" placeholder="Reference, name, e-mail or mobile…">
    <select class="form-select form-select-sm" name="type">
      <option value="">All types</option>
      <option value="primary" <?= $type === 'primary' ? 'selected' : '' ?>>Primary</option>
      <option value="student" <?= $type === 'student' ? 'selected' : '' ?>>Student</option>
    </select>
    <button class="btn btn-sm btn-navy" type="submit">Filter</button>
  </form>
</div>

<div class="table-wrap">
  <table class="table-aisu">
    <thead><tr><th>Reference</th><th>Applicant</th><th>Type</th><th>State</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
    <tbody>
      <?php if (!$pager['items']): ?>
        <tr><td colspan="7"><div class="empty-state"><i class="fa-regular fa-folder-open"></i>No applications match this view.</div></td></tr>
      <?php endif; ?>
      <?php foreach ($pager['items'] as $application): ?>
        <tr>
          <td class="mono"><?= e($application['application_no']) ?></td>
          <td><?= e($application['full_name']) ?><br><small><?= e($application['email']) ?> · <?= e($application['mobile']) ?></small></td>
          <td><span class="badge badge-navy"><?= e(humanise($application['membership_type'])) ?></span></td>
          <td><?= e($application['state_name'] ?? '—') ?></td>
          <td><span class="badge <?= status_class($application['status']) ?>"><?= e(humanise($application['status'])) ?></span></td>
          <td><?= e(fmt_date($application['created_at'])) ?></td>
          <td class="text-end"><a class="btn btn-sm btn-outline-navy" href="<?= url('admin/applications/' . $application['id']) ?>">Review</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center mt-2">
  <small class="text-muted-2">Showing <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> of <?= number_format($pager['total']) ?></small>
  <?= paginate_links($pager, url('admin/applications') . '?' . http_build_query(array_diff_key($_GET, ['page' => '']))) ?>
</div>
