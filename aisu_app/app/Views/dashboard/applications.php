<?php /** @var array $applications, $internships, $proposals, $registrations */ ?>
<div class="dash-panel mb-4">
  <h2 class="h6 mb-3">Membership applications</h2>
  <?php if (!$applications): ?>
    <p class="small text-muted-2 mb-0">No membership applications. <a href="<?= url('join') ?>">Apply now</a>.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead><tr><th>Reference</th><th>Type</th><th>Status</th><th>Submitted</th><th>Review notes</th></tr></thead>
        <tbody>
          <?php foreach ($applications as $application): ?>
            <tr>
              <td class="mono"><?= e($application['application_no']) ?></td>
              <td><?= e(humanise($application['membership_type'])) ?></td>
              <td><span class="badge <?= status_class($application['status']) ?>"><?= e(humanise($application['status'])) ?></span></td>
              <td><?= e(fmt_date($application['created_at'])) ?></td>
              <td><small><?= e($application['review_notes'] ?: '—') ?></small></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="dash-panel">
      <h2 class="h6 mb-3">Internship applications</h2>
      <?php if (!$internships): ?>
        <p class="small text-muted-2 mb-0">No internship applications. <a href="<?= url('internships') ?>">Browse openings</a>.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table-aisu">
            <thead><tr><th>Internship</th><th>Status</th><th>Applied</th></tr></thead>
            <tbody>
              <?php foreach ($internships as $item): ?>
                <tr><td><?= e($item['title'] ?? '—') ?></td><td><span class="badge <?= status_class($item['status']) ?>"><?= e(humanise($item['status'])) ?></span></td><td><?= e(fmt_date($item['created_at'])) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="dash-panel">
      <h2 class="h6 mb-3">Competition registrations</h2>
      <?php if (!$registrations): ?>
        <p class="small text-muted-2 mb-0">No registrations. <a href="<?= url('competitions') ?>">See competitions</a>.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table-aisu">
            <thead><tr><th>Competition</th><th>Registration</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($registrations as $registration): ?>
                <tr><td><?= e($registration['title'] ?? '—') ?></td><td class="mono"><?= e($registration['registration_no']) ?></td><td><span class="badge <?= status_class($registration['status']) ?>"><?= e(humanise($registration['status'])) ?></span></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="dash-panel mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h6 mb-0">Innovation proposals</h2>
    <a class="btn btn-sm btn-brand" href="<?= url('join/innovation') ?>">New proposal</a>
  </div>
  <?php if (!$proposals): ?>
    <p class="small text-muted-2 mb-0">No proposals submitted.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead><tr><th>Proposal No.</th><th>Title</th><th>Stage</th><th>Status</th><th>Review notes</th></tr></thead>
        <tbody>
          <?php foreach ($proposals as $proposal): ?>
            <tr>
              <td class="mono"><?= e($proposal['proposal_no']) ?></td>
              <td><?= e($proposal['title']) ?></td>
              <td><?= e(humanise($proposal['stage'])) ?></td>
              <td><span class="badge <?= status_class($proposal['status']) ?>"><?= e(humanise($proposal['status'])) ?></span></td>
              <td><small><?= e($proposal['review_notes'] ?: '—') ?></small></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
