<?php /** @var array $attempt, $answers */ ?>
<section class="section">
  <div class="container" style="max-width:820px">
    <div class="form-card text-center mb-4">
      <span class="icon-tile" style="width:64px;height:64px;font-size:1.5rem"><i class="fa-solid fa-flag-checkered"></i></span>
      <h1 style="font-size:1.6rem">Quiz complete</h1>
      <p class="mb-2"><?= e($attempt['room_name'] ?? 'Quiz attempt') ?> · <?= e(fmt_datetime((string) $attempt['started_at'])) ?></p>
      <div class="row g-3 mt-3 justify-content-center">
        <div class="col-6 col-md-3"><div class="stat-tile"><span>Score</span><strong><?= e((string) $attempt['score']) ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="stat-tile"><span>Correct</span><strong><?= (int) $attempt['correct'] ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="stat-tile"><span>Wrong</span><strong><?= (int) $attempt['wrong'] ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="stat-tile"><span>Attempted</span><strong><?= (int) $attempt['attempted'] ?>/<?= (int) $attempt['total_questions'] ?></strong></div></div>
      </div>
      <div class="d-flex justify-content-center gap-2 mt-4">
        <a class="btn btn-outline-navy" href="<?= url('quiz') ?>">Back to quiz portal</a>
        <a class="btn btn-brand" href="<?= url('dashboard/quiz') ?>">My attempt history</a>
      </div>
    </div>

    <?php if ($answers): ?>
      <div class="panel">
        <h2 class="h6">Answer review</h2>
        <div class="d-grid gap-3 mt-3">
          <?php foreach ($answers as $index => $answer): ?>
            <?php $correct = strtoupper((string) $answer['selected_option']) === strtoupper((string) $answer['correct_option']); ?>
            <div class="border rounded-3 p-3">
              <div class="d-flex justify-content-between">
                <strong style="font-size:.9rem"><?= $index + 1 ?>. <?= e($answer['question']) ?></strong>
                <span class="badge <?= $correct ? 'badge-success' : 'badge-danger' ?>"><?= $correct ? 'Correct' : 'Incorrect' ?></span>
              </div>
              <div class="small mt-2 text-muted-2">Your answer: <strong><?= e($answer['selected_option'] ?: 'Not answered') ?></strong> · Correct: <strong><?= e($answer['correct_option']) ?></strong></div>
              <?php if ($answer['explanation']): ?><p class="small mb-0 mt-2"><?= e($answer['explanation']) ?></p><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
