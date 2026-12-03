<?php /** @var array $competition, $stats */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title"><?= e($competition['title']) ?></h1>
    <p class="small text-muted-2 mb-0">
      <?= e($competition['program_code']) ?> · <?= e(humanise((string) $competition['status'])) ?>
      · <?= e(fmt_date($competition['start_date'])) ?><?= $competition['end_date'] ? ' – ' . e(fmt_date($competition['end_date'])) : '' ?>
    </p>
  </div>
  <div class="d-flex gap-1">
    <a class="btn btn-sm btn-outline-navy" href="<?= url('competitions/' . $competition['slug']) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-globe me-1"></i>Public page</a>
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/competitions/' . $competition['id'] . '/edit') ?>"><i class="fa-solid fa-pen me-1"></i>Edit</a>
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/competitions') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>All</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ([
      'registrations' => 'Registrations',
      'submissions'   => 'Submissions',
      'results'       => 'Result rows',
      'published'     => 'Published rows',
      'questions'     => 'Questions',
      'certificates'  => 'Certificates',
  ] as $key => $label): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <div class="stat-tile"><span><?= e($label) ?></span><strong><?= number_format((int) ($stats[$key] ?? 0)) ?></strong></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="panel">
  <div class="panel-head"><h2>Competition actions</h2></div>
  <p class="small text-muted-2">Work through the steps in order: questions and teams, then results, winners, leaderboard and certificates.</p>

  <div class="row g-2 mt-1">
    <div class="col-md-6 col-xl-3">
      <a class="btn w-100 text-white" style="background:#6f42c1" href="<?= url('admin/competitions/' . $competition['id'] . '/questions') ?>">
        <i class="fa-solid fa-circle-question me-1"></i>Questions
      </a>
    </div>
    <div class="col-md-6 col-xl-3">
      <a class="btn btn-dark w-100" href="<?= url('admin/competitions/' . $competition['id'] . '/teams/create') ?>">
        <i class="fa-solid fa-people-group me-1"></i>Create Team
      </a>
    </div>
    <div class="col-md-6 col-xl-3">
      <a class="btn w-100 text-white" style="background:#0d6efd" href="<?= url('admin/competitions/' . $competition['id'] . '/results') ?>">
        <i class="fa-solid fa-table-list me-1"></i>Submit Results
      </a>
    </div>
    <div class="col-md-6 col-xl-3">
      <form method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/publish') ?>" data-confirm="Publish the leaderboard to the public competition page?">
        <?= csrf_field() ?>
        <button class="btn btn-success w-100" type="submit"><i class="fa-solid fa-ranking-star me-1"></i>Publish Leaderboard</button>
      </form>
    </div>
    <div class="col-md-6 col-xl-4">
      <form method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/declare-winners') ?>" data-confirm="Rank all result rows by score and declare the top three?">
        <?= csrf_field() ?>
        <button class="btn btn-danger w-100" type="submit"><i class="fa-solid fa-trophy me-1"></i>Declare Winners &amp; Runners</button>
      </form>
    </div>
    <div class="col-md-6 col-xl-4">
      <form method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/certificates/participation') ?>" data-confirm="Issue a participation certificate to every registered participant who does not have one?">
        <?= csrf_field() ?>
        <button class="btn btn-warning w-100" type="submit"><i class="fa-solid fa-certificate me-1"></i>Issue Part. Certs</button>
        <div class="form-check mt-2 text-start">
          <input class="form-check-input" type="checkbox" value="1" id="email-participation" name="send_email">
          <label class="form-check-label small" for="email-participation">E-mail recipients</label>
        </div>
      </form>
    </div>
    <div class="col-md-6 col-xl-4">
      <form method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/certificates/winners') ?>" data-confirm="Issue certificates to the declared winners and runners?">
        <?= csrf_field() ?>
        <button class="btn btn-warning w-100" type="submit"><i class="fa-solid fa-medal me-1"></i>Issue Winner/Runner Certs</button>
        <div class="form-check mt-2 text-start">
          <input class="form-check-input" type="checkbox" value="1" id="email-winners" name="send_email">
          <label class="form-check-label small" for="email-winners">E-mail recipients</label>
        </div>
      </form>
    </div>
  </div>

  <div class="note mt-4">
    <strong>Order of operations:</strong> Submit Results validates scores/times and saves them as a draft. Declare Winners ranks rows that have a score or time (ignoring blank drafts) and labels the top three. Publish Leaderboard makes results public. Certificate buttons skip participants who already have that certificate; tick <em>E-mail recipients</em> to notify them when the certificates are issued.
  </div>
</div>
