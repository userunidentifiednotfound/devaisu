<?php /** @var array $room, $attempts */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Results</span>
    <h1>Leaderboard — <?= e($room['name']) ?></h1>
    <p><?= (int) $room['question_count'] ?> questions · <?= (int) round($room['duration_seconds'] / 60) ?> minutes · Room code <?= e($room['code']) ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('quiz') ?>">Quiz</a><span>/</span><span>Leaderboard</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (!$attempts): ?>
      <div class="panel empty-state"><i class="fa-solid fa-trophy"></i>No completed attempts yet.</div>
    <?php else: ?>
      <div class="panel">
        <div class="table-wrap">
          <table class="table-aisu">
            <thead><tr><th>Rank</th><th>Participant</th><th>Score</th><th>Correct</th><th>Wrong</th><th>Attempted</th><th>Time taken</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($attempts as $index => $attempt): ?>
                <?php
                  $rank = $index + 1;
                  $medal = $rank === 1 ? 'badge-success' : ($rank === 2 ? 'badge-info' : ($rank === 3 ? 'badge-warning' : 'badge-navy'));
                  $time = $attempt['duration_seconds'] !== null
                    ? sprintf('%d:%02d', (int) floor((int) $attempt['duration_seconds'] / 60), (int) $attempt['duration_seconds'] % 60)
                    : '—';
                ?>
                <tr>
                  <td><span class="badge <?= $medal ?>"><?= e(ordinal($rank)) ?></span></td>
                  <td><?= e($attempt['user_name'] ?? '—') ?></td>
                  <td><?= e((string) $attempt['score']) ?></td>
                  <td><?= (int) $attempt['correct'] ?></td>
                  <td><?= (int) $attempt['wrong'] ?></td>
                  <td><?= (int) $attempt['attempted'] ?>/<?= (int) $attempt['total_questions'] ?></td>
                  <td class="mono"><?= e($time) ?></td>
                  <td><span class="badge <?= status_class($attempt['status']) ?>"><?= e(humanise($attempt['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
    <div class="mt-3"><a class="btn btn-outline-navy" href="<?= url('quiz') ?>">Back to quiz portal</a></div>
  </div>
</section>
