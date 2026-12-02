<?php /** @var array $attempt, $questions, $answers */ ?>
<section class="section" style="padding-top:2.5rem">
  <div class="container quiz-shell">
    <div id="quiz-app"
         data-attempt="<?= (int) $attempt['id'] ?>"
         data-expires="<?= (int) strtotime((string) $attempt['expires_at']) ?>"
         data-total="<?= (int) $attempt['total_questions'] ?>"
         data-answered="<?= count($answers) ?>"
         data-answer-url="<?= url('quiz/answer') ?>"
         data-event-url="<?= url('quiz/event') ?>">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
          <div class="section-label mb-1"><?= e($attempt['room_name'] ?? 'Quiz') ?></div>
          <h1 style="font-size:1.5rem;margin:0">Attempt #<?= (int) $attempt['id'] ?></h1>
        </div>
        <div class="text-end">
          <div class="small text-muted-2">Answered <span id="quiz-answered"><?= count($answers) ?> / <?= (int) $attempt['total_questions'] ?></span></div>
          <div class="quiz-progress mt-1" style="width:160px"><span id="quiz-progress" style="width:<?= (int) round((count($answers) / max(1, (int) $attempt['total_questions'])) * 100) ?>%"></span></div>
        </div>
      </div>

      <div class="quiz-timer mb-4" id="quiz-timer">
        <div class="d-flex align-items-center gap-2"><i class="fa-regular fa-clock text-orange"></i><span class="small text-muted-2">Time remaining</span></div>
        <strong id="quiz-clock">--:--</strong>
      </div>

      <div class="alert alert-warning small d-flex justify-content-between align-items-center" id="quiz-tab-box">
        <span><i class="fa-solid fa-triangle-exclamation me-2"></i>Tab switches: <strong id="quiz-tab-count">0 / 3</strong>. Switching tabs more than 3 times auto-submits the quiz. Stay in fullscreen.</span>
        <button type="button" class="btn btn-sm btn-outline-navy" onclick="(document.documentElement.requestFullscreen||function(){})()">Enter fullscreen</button>
      </div>

      <div class="alert alert-info small"><i class="fa-solid fa-circle-info me-2"></i>Answers save automatically. Do not close this tab. The quiz submits itself when the timer ends.</div>

      <form id="quiz-form" method="post" action="<?= url('quiz/submit') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="attempt_id" value="<?= (int) $attempt['id'] ?>">
        <?php foreach ($questions as $index => $question): ?>
          <div class="question-card">
            <div class="d-flex justify-content-between">
              <span class="badge badge-navy mb-2">Question <?= $index + 1 ?> of <?= count($questions) ?></span>
              <small class="text-muted-2"><?= (int) $question['marks'] ?> mark<?= (int) $question['marks'] === 1 ? '' : 's' ?></small>
            </div>
            <h3><?= e($question['question']) ?></h3>
            <div class="mt-3">
              <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $column): ?>
                <?php $selected = ($answers[(int) $question['id']] ?? '') === $letter; ?>
                <label class="option <?= $selected ? 'selected' : '' ?>">
                  <input type="radio" name="q_<?= (int) $question['id'] ?>" value="<?= $letter ?>" <?= $selected ? 'checked' : '' ?>>
                  <span><span class="option-letter"><?= $letter ?>.</span> <?= e($question[$column]) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
          <span class="small text-muted-2">Unanswered questions score zero.</span>
          <button class="btn btn-brand btn-lg" type="submit" onclick="return confirm('Submit your quiz now? You cannot change answers afterwards.')">Submit quiz</button>
        </div>
      </form>
    </div>
  </div>
</section>
