<?php /** @var array $applicationsByStatus, $applicationsByState, $membersByValidity, $complaintsByCategory, $competitionParticipation, $certificatesByType, $quizStats, $internshipStats */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Reports</h1>
    <p class="small text-muted-2 mb-0">Aggregated figures, exported directly from the database.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php foreach (['members' => 'Members', 'applications' => 'Applications', 'complaints' => 'Complaints', 'certificates' => 'Certificates', 'quizzes' => 'Quizzes'] as $key => $label): ?>
      <?php if (can('exports.run')): ?>
        <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/reports/export?report=' . $key) ?>"><i class="fa-solid fa-file-csv me-1"></i><?= $label ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="panel">
      <div class="panel-head"><h2>Membership validity</h2></div>
      <div class="row g-2">
        <div class="col-4"><div class="stat-tile"><span>Valid</span><strong><?= number_format($membersByValidity['valid']) ?></strong></div></div>
        <div class="col-4"><div class="stat-tile"><span>Expiring 60d</span><strong><?= number_format($membersByValidity['expiring']) ?></strong></div></div>
        <div class="col-4"><div class="stat-tile"><span>Expired</span><strong><?= number_format($membersByValidity['expired']) ?></strong></div></div>
      </div>
    </div>
    <div class="panel mt-4">
      <div class="panel-head"><h2>Applications by status</h2></div>
      <table class="table-aisu">
        <tbody>
          <?php foreach ($applicationsByStatus as $row): ?>
            <tr><td><span class="badge <?= status_class($row['status']) ?>"><?= e(humanise((string) $row['status'])) ?></span></td><td class="text-end"><?= number_format((int) $row['total']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$applicationsByStatus): ?><tr><td class="text-muted-2">No data.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel mt-4">
      <div class="panel-head"><h2>Complaints by category</h2></div>
      <table class="table-aisu">
        <thead><tr><th>Category</th><th class="text-end">Total</th><th class="text-end">Resolved</th></tr></thead>
        <tbody>
          <?php foreach ($complaintsByCategory as $row): ?>
            <tr><td><?= e(humanise((string) $row['category'])) ?></td><td class="text-end"><?= (int) $row['total'] ?></td><td class="text-end"><?= (int) $row['resolved'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$complaintsByCategory): ?><tr><td colspan="3" class="text-muted-2">No data.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="panel">
      <div class="panel-head"><h2>Applications by state</h2></div>
      <table class="table-aisu">
        <tbody>
          <?php foreach ($applicationsByState as $row): ?>
            <tr><td><?= e($row['name']) ?></td><td class="text-end"><?= number_format((int) $row['total']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$applicationsByState): ?><tr><td class="text-muted-2">No data.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel mt-4">
      <div class="panel-head"><h2>Competition participation</h2></div>
      <table class="table-aisu">
        <thead><tr><th>Competition</th><th class="text-end">Registered</th><th class="text-end">Entries</th></tr></thead>
        <tbody>
          <?php foreach ($competitionParticipation as $row): ?>
            <tr><td><?= e(mb_strimwidth((string) $row['title'], 0, 32, '…')) ?></td><td class="text-end"><?= (int) $row['registrations'] ?></td><td class="text-end"><?= (int) $row['submissions'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$competitionParticipation): ?><tr><td colspan="3" class="text-muted-2">No data.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel mt-4">
      <div class="panel-head"><h2>Quiz & internship activity</h2></div>
      <div class="row g-2 mb-3">
        <div class="col-4"><div class="stat-tile"><span>Attempts</span><strong><?= number_format($quizStats['attempts']) ?></strong></div></div>
        <div class="col-4"><div class="stat-tile"><span>Avg score</span><strong><?= e((string) $quizStats['average']) ?></strong></div></div>
        <div class="col-4"><div class="stat-tile"><span>Focus losses</span><strong><?= number_format($quizStats['focus']) ?></strong></div></div>
      </div>
      <table class="table-aisu">
        <tbody>
          <?php foreach ($internshipStats as $row): ?>
            <tr><td><span class="badge <?= status_class($row['status']) ?>"><?= e(humanise((string) $row['status'])) ?></span></td><td class="text-end"><?= (int) $row['total'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$internshipStats): ?><tr><td class="text-muted-2">No internship applications yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
      <div class="mt-3">
        <h3 class="h6">Certificates by type</h3>
        <?php foreach ($certificatesByType as $row): ?>
          <div class="d-flex justify-content-between small py-1 border-bottom"><span><?= e($row['certificate_type']) ?></span><strong><?= (int) $row['total'] ?></strong></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
