<?php /** @var array $rooms, $attempts, $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Assessments</span>
    <h1>Quiz Portal</h1>
    <p>Join a timed quiz room with the code shared by the organiser. Timing is enforced on the server.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Quiz</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <div class="form-card">
          <h2 class="h5">Join a quiz room</h2>
          <?php if (!auth()): ?>
            <p class="small text-muted-2">You need an account so your attempt can be recorded fairly. Sign in or create one — it takes a minute.</p>
            <div class="d-flex gap-2">
              <a class="btn btn-brand" href="<?= url('login') ?>">Sign in</a>
              <a class="btn btn-outline-navy" href="<?= url('register') ?>">Create account</a>
            </div>
          <?php else: ?>
            <form method="post" action="<?= url('quiz/join') ?>" data-once>
              <?= csrf_field() ?>
              <label class="form-label required" for="code">Room code</label>
              <div class="input-group">
                <input class="form-control text-uppercase" id="code" name="code" maxlength="20" placeholder="e.g. AISU2026" required autocomplete="off">
                <button class="btn btn-brand" type="submit">Join</button>
              </div>
              <p class="form-text mt-2">Each room allows one attempt per member. The clock starts when you join.</p>
            </form>
          <?php endif; ?>
        </div>
        <div class="panel mt-4">
          <h3 class="h6">Integrity notice</h3>
          <p class="small text-muted-2 mb-0">Timers run on the server, answers are logged with timestamps, and tab/focus changes are recorded for review. These measures deter misconduct and provide an audit trail; they cannot guarantee that a candidate never uses outside help, so results remain subject to organiser review.</p>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="panel">
          <div class="panel-head"><h2 class="h6 mb-0">Open rooms</h2><span class="badge badge-navy"><?= count($rooms) ?></span></div>
          <?php if (!$rooms): ?>
            <div class="empty-state"><i class="fa-regular fa-circle-question"></i>No quiz rooms are open right now.</div>
          <?php else: ?>
            <div class="d-grid gap-2">
              <?php foreach ($rooms as $room): ?>
                <div class="border rounded-3 p-3 d-flex justify-content-between align-items-center gap-3">
                  <div>
                    <strong class="d-block" style="font-size:.92rem"><?= e($room['name']) ?></strong>
                    <small class="text-muted-2"><?= (int) $room['question_count'] ?> questions · <?= (int) round($room['duration_seconds'] / 60) ?> minutes</small>
                  </div>
                  <span class="badge badge-success">Open</span>
                  <a class="small" href="<?= url('quiz/leaderboard/' . $room['code']) ?>">Leaderboard</a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($attempts): ?>
          <div class="panel mt-4">
            <div class="panel-head"><h2 class="h6 mb-0">My recent attempts</h2><a class="small" href="<?= url('dashboard/quiz') ?>">All</a></div>
            <div class="table-wrap">
              <table class="table-aisu">
                <thead><tr><th>Room</th><th>Score</th><th>Status</th><th></th></tr></thead>
                <tbody>
                  <?php foreach (array_slice($attempts, 0, 5) as $attempt): ?>
                    <tr>
                      <td><?= e($attempt['room_name'] ?? '—') ?></td>
                      <td><?= e((string) $attempt['score']) ?></td>
                      <td><span class="badge <?= status_class($attempt['status']) ?>"><?= e(humanise($attempt['status'])) ?></span></td>
                      <td><a class="small" href="<?= url('quiz/attempt/' . $attempt['id']) ?>">Open</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
