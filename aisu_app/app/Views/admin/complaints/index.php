<?php /** @var array $pager, $statuses, $categories; @var string $status, $category, $query */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Complaints</h1>
    <p class="small text-muted-2 mb-0"><?= number_format($pager['total']) ?> in view · urgent cases are listed first.</p>
  </div>
  <div class="d-flex gap-1 flex-wrap">
    <a class="chip <?= $status === '' ? 'active' : '' ?>" href="<?= url('admin/complaints') ?>">All</a>
    <?php foreach ($statuses as $option): ?>
      <a class="chip <?= $status === $option ? 'active' : '' ?>" href="<?= url('admin/complaints?status=' . $option) ?>"><?= e(humanise($option)) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel mb-3">
  <form class="admin-filters" method="get" action="<?= url('admin/complaints') ?>">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= attr($status) ?>"><?php endif; ?>
    <input class="form-control form-control-sm" style="max-width:280px" type="search" name="q" value="<?= attr($query) ?>" placeholder="Reference, subject or e-mail…">
    <select class="form-select form-select-sm" name="category">
      <option value="">All categories</option>
      <?php foreach ($categories as $value => $label): ?>
        <option value="<?= attr($value) ?>" <?= $category === $value ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-navy" type="submit">Filter</button>
  </form>
</div>

<div class="table-wrap">
  <table class="table-aisu">
    <thead><tr><th>Reference</th><th>Subject</th><th>Category</th><th>Priority</th><th>Status</th><th>Assigned</th><th>Filed</th><th></th></tr></thead>
    <tbody>
      <?php if (!$pager['items']): ?>
        <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-shield-halved"></i>No complaints match this view.</div></td></tr>
      <?php endif; ?>
      <?php foreach ($pager['items'] as $complaint): ?>
        <tr>
          <td class="mono"><?= e($complaint['reference_no']) ?></td>
          <td><?= e(mb_strimwidth((string) $complaint['subject'], 0, 46, '…')) ?><br><small><?= $complaint['is_anonymous'] ? 'Anonymous' : e((string) ($complaint['complainant_email'] ?: 'No e-mail')) ?></small></td>
          <td><?= e($categories[$complaint['category']] ?? humanise((string) $complaint['category'])) ?></td>
          <td><span class="badge <?= $complaint['priority'] === 'urgent' ? 'badge-danger' : ($complaint['priority'] === 'high' ? 'badge-warning' : 'badge-muted') ?>"><?= e(humanise((string) $complaint['priority'])) ?></span></td>
          <td><span class="badge <?= status_class($complaint['status']) ?>"><?= e(humanise((string) $complaint['status'])) ?></span></td>
          <td><?= e($complaint['assigned_name'] ?? '—') ?></td>
          <td><?= e(fmt_date($complaint['created_at'])) ?></td>
          <td class="text-end"><a class="btn btn-sm btn-outline-navy" href="<?= url('admin/complaints/' . $complaint['id']) ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center mt-2">
  <small class="text-muted-2">Showing <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> of <?= number_format($pager['total']) ?></small>
  <?= paginate_links($pager, url('admin/complaints') . '?' . http_build_query(array_diff_key($_GET, ['page' => '']))) ?>
</div>
