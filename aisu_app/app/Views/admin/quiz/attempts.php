<?php /** @var array $pager, $rooms; @var int $room; @var string $status */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Quiz Attempts</h1>
    <p class="small text-muted-2 mb-0">Server-recorded attempts, scores and integrity events.</p>
  </div>
  <div class="d-flex gap-1">
    <a class="chip <?= $status === '' ? 'active' : '' ?>" href="<?= url('admin/quiz/attempts') ?>">All</a>
    <?php foreach (['in_progress', 'submitted', 'expired'] as $option): ?>
      <a class="chip <?= $status === $option ? 'active' : '' ?>" href="<?= url('admin/quiz/attempts?status=' . $option) ?>"><?= e(humanise($option)) ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div class="panel mb-3">
  <form class="admin-filters" method="get" action="<?= url('admin/quiz/attempts') ?>">
    <select class="form-select form-select-sm" name="room">
      <option value="">All rooms</option>
      <?php foreach ($rooms as $item): ?>
        <option value="<?= (int) $item['id'] ?>" <?= $room === (int) $item['id'] ? 'selected' : '' ?>><?= e($item['name']) ?> (<?= e($item['code']) ?>)</option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-navy" type="submit">Filter</button>
  </form>
</div>
<div class="table-wrap">
  <table class="table-aisu">
    <thead><tr><th>#</th><th>User</th><th>Room</th><th>Score</th><th>Correct</th><th>Focus losses</th><th>Status</th><th>Started</th><th></th></tr></thead>
    <tbody>
      <?php if (!$pager['items']): ?><tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-clipboard-check"></i>No attempts recorded.</div></td></tr><?php endif; ?>
      <?php foreach ($pager['items'] as $attempt): ?>
        <tr>
          <td><?= (int) $attempt['id'] ?></td>
          <td><?= e($attempt['user_name'] ?? '—') ?></td>
          <td><?= e($attempt['room_name'] ?? '—') ?></td>
          <td><?= e((string) $attempt['score']) ?></td>
          <td><?= (int) $attempt['correct'] ?>/<?= (int) $attempt['total_questions'] ?></td>
          <td><span class="badge <?= (int) $attempt['focus_loss_count'] > 0 ? 'badge-warning' : 'badge-muted' ?>"><?= (int) $attempt['focus_loss_count'] ?></span></td>
          <td><span class="badge <?= status_class($attempt['status']) ?>"><?= e(humanise($attempt['status'])) ?></span></td>
          <td><?= e(fmt_datetime($attempt['started_at'])) ?></td>
          <td class="text-end"><a class="btn btn-sm btn-outline-navy" href="<?= url('admin/quiz/attempts/' . $attempt['id']) ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center mt-2">
  <small class="text-muted-2">Showing <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> of <?= number_format($pager['total']) ?></small>
  <?= paginate_links($pager, url('admin/quiz/attempts') . '?' . http_build_query(array_diff_key($_GET, ['page' => '']))) ?>
</div>
