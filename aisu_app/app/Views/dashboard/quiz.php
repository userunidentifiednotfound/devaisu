<?php /** @var array $attempts */ ?>
<div class="dash-panel">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h6 mb-0">Quiz attempts</h2>
    <a class="btn btn-sm btn-brand" href="<?= url('quiz') ?>">Join a quiz</a>
  </div>
  <?php if (!$attempts): ?>
    <div class="empty-state"><i class="fa-solid fa-stopwatch"></i><p class="mb-0">You have not attempted a quiz yet.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead><tr><th>Room</th><th>Started</th><th>Score</th><th>Correct</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($attempts as $attempt): ?>
            <tr>
              <td><?= e($attempt['room_name'] ?? '—') ?></td>
              <td><?= e(fmt_datetime($attempt['started_at'])) ?></td>
              <td><?= e((string) $attempt['score']) ?></td>
              <td><?= (int) $attempt['correct'] ?>/<?= (int) $attempt['total_questions'] ?></td>
              <td><span class="badge <?= status_class($attempt['status']) ?>"><?= e(humanise($attempt['status'])) ?></span></td>
              <td><a class="small" href="<?= url('quiz/attempt/' . $attempt['id']) ?>">Open</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
