<?php /** @var array $attempt, $answers, $events */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Quiz attempt #<?= (int) $attempt['id'] ?></h1>
    <p class="small text-muted-2 mb-0"><?= e($attempt['user_name'] ?? '—') ?> · <?= e($attempt['room_name'] ?? '—') ?> · started <?= e(fmt_datetime($attempt['started_at'])) ?></p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/quiz/attempts') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Back</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="metric"><span>Score</span><strong><?= e((string) $attempt['score']) ?></strong></div></div>
  <div class="col-6 col-lg-3"><div class="metric"><span>Correct / wrong</span><strong><?= (int) $attempt['correct'] ?> / <?= (int) $attempt['wrong'] ?></strong></div></div>
  <div class="col-6 col-lg-3"><div class="metric"><span>Duration</span><strong><?= (int) round(((int) $attempt['duration_seconds']) / 60) ?> min</strong></div></div>
  <div class="col-6 col-lg-3"><div class="metric"><span>Status</span><strong style="font-size:1rem"><?= e(humanise($attempt['status'])) ?></strong></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="panel">
      <div class="panel-head"><h2>Answers</h2></div>
      <?php if (!$answers): ?><p class="small text-muted-2 mb-0">No answers were saved.</p><?php endif; ?>
      <div class="d-grid gap-2">
        <?php foreach ($answers as $index => $answer): ?>
          <?php $correct = strtoupper((string) $answer['selected_option']) === strtoupper((string) $answer['correct_option']); ?>
          <div class="border rounded-3 p-3">
            <div class="d-flex justify-content-between gap-2">
              <strong style="font-size:.86rem"><?= $index + 1 ?>. <?= e($answer['question']) ?></strong>
              <span class="badge <?= $correct ? 'badge-success' : 'badge-danger' ?>"><?= $correct ? 'Correct' : 'Wrong' ?></span>
            </div>
            <div class="small text-muted-2 mt-1">Selected: <strong><?= e($answer['selected_option'] ?: '—') ?></strong> · Correct: <strong><?= e($answer['correct_option']) ?></strong> · <?= e(fmt_datetime($answer['answered_at'])) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <div class="panel-head"><h2>Integrity events</h2></div>
      <p class="small text-muted-2">Focus and visibility events are recorded as evidence for review. They cannot prove a candidate did not use outside help.</p>
      <?php if (!$events): ?><p class="small text-muted-2 mb-0">No events recorded.</p><?php else: ?>
        <ul class="timeline">
          <?php foreach ($events as $event): ?>
            <li><strong><?= e(humanise($event['event_type'])) ?></strong><span><?= e(fmt_datetime($event['created_at'])) ?><?= $event['details'] ? ' — ' . e($event['details']) : '' ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>
