<?php /** @var array $metrics, $recentApplications, $recentComplaints, $recentAudit, $monthly, $byState, $membershipSplit */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="admin-title">Dashboard</h1>
    <p class="small text-muted-2 mb-0">Figures are read live from the database. <?= e(fmt_datetime(now())) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/reports') ?>"><i class="fa-solid fa-chart-column me-1"></i>Reports</a>
    <a class="btn btn-sm btn-brand" href="<?= url('admin/applications?status=submitted') ?>"><i class="fa-solid fa-file-signature me-1"></i>Review queue</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="metric"><span class="icon"><i class="fa-solid fa-file-signature"></i></span><span>Pending applications</span><strong><?= number_format($metrics['pending']) ?></strong><small>of <?= number_format($metrics['applications_total']) ?> total</small></div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="metric"><span class="icon"><i class="fa-solid fa-id-card"></i></span><span>Active primary members</span><strong><?= number_format($metrics['members']) ?></strong><small><?= number_format($metrics['students']) ?> student members</small></div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="metric"><span class="icon"><i class="fa-solid fa-certificate"></i></span><span>Certificates issued</span><strong><?= number_format($metrics['certificates']) ?></strong><small><?= number_format($metrics['institutions']) ?> institutions</small></div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="metric"><span class="icon"><i class="fa-solid fa-shield-halved"></i></span><span>Open complaints</span><strong><?= number_format($metrics['complaints_open']) ?></strong><small>Renewal fees <?= e(money($metrics['revenue'])) ?></small></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel">
      <div class="panel-head">
        <h2>Latest applications</h2>
        <a class="small" href="<?= url('admin/applications') ?>">View all</a>
      </div>
      <?php if (!$recentApplications): ?>
        <p class="small text-muted-2 mb-0">No applications yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table-aisu">
            <thead><tr><th>Reference</th><th>Applicant</th><th>Type</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($recentApplications as $application): ?>
                <tr>
                  <td class="mono"><?= e($application['application_no']) ?></td>
                  <td><?= e($application['full_name']) ?><br><small><?= e($application['email']) ?></small></td>
                  <td><?= e(humanise($application['membership_type'])) ?></td>
                  <td><span class="badge <?= status_class($application['status']) ?>"><?= e(humanise($application['status'])) ?></span></td>
                  <td><a class="small" href="<?= url('admin/applications/' . $application['id']) ?>">Review</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel mt-4">
      <div class="panel-head"><h2>Applications by month</h2></div>
      <?php
      $maxTotal = 1;
      foreach ($monthly as $row) { $maxTotal = max($maxTotal, (int) $row['total']); }
      ?>
      <?php if (!$monthly): ?><p class="small text-muted-2 mb-0">No data yet.</p><?php endif; ?>
      <div class="d-flex align-items-end gap-3" style="height:150px">
        <?php foreach ($monthly as $row): ?>
          <div class="flex-fill text-center">
            <div style="height:110px;display:flex;align-items:flex-end">
              <div style="width:100%;height:<?= max(4, (int) round(((int) $row['total'] / $maxTotal) * 100)) ?>%;background:linear-gradient(180deg,var(--aisu-orange),var(--aisu-burnt));border-radius:6px 6px 0 0"></div>
            </div>
            <small class="text-muted-2 d-block mt-1" style="font-size:.68rem"><?= e($row['month']) ?></small>
            <strong style="font-size:.78rem"><?= (int) $row['total'] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="panel">
      <div class="panel-head"><h2>Membership split</h2></div>
      <div class="row g-2">
        <div class="col-6"><div class="stat-tile"><span>Primary</span><strong><?= number_format($membershipSplit['primary']) ?></strong></div></div>
        <div class="col-6"><div class="stat-tile"><span>Student</span><strong><?= number_format($membershipSplit['student']) ?></strong></div></div>
      </div>
      <div class="mt-3">
        <div class="quiz-progress"><span style="width:<?= (int) round(($membershipSplit['primary'] / max(1, $membershipSplit['primary'] + $membershipSplit['student'])) * 100) ?>%"></span></div>
        <small class="text-muted-2">Share of active primary memberships</small>
      </div>
    </div>

    <div class="panel mt-4">
      <div class="panel-head"><h2>Top states</h2></div>
      <?php if (!$byState): ?><p class="small text-muted-2 mb-0">No state data yet.</p><?php endif; ?>
      <div class="d-grid gap-2">
        <?php foreach ($byState as $row): ?>
          <div class="d-flex justify-content-between align-items-center">
            <span class="small"><?= e($row['name']) ?></span>
            <span class="badge badge-navy"><?= (int) $row['total'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="panel mt-4">
      <div class="panel-head"><h2>Recent activity</h2><a class="small" href="<?= url('admin/audit-logs') ?>">Audit log</a></div>
      <ul class="timeline">
        <?php foreach ($recentAudit as $entry): ?>
          <li>
            <strong><?= e(humanise($entry['action'])) ?><?= $entry['entity_type'] ? ' · ' . e($entry['entity_type']) : '' ?></strong>
            <span><?= e($entry['user_name'] ?? 'System') ?> · <?= e(fmt_datetime($entry['created_at'])) ?></span>
          </li>
        <?php endforeach; ?>
        <?php if (!$recentAudit): ?><li><span>No activity yet.</span></li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>

<div class="panel mt-4">
  <div class="panel-head"><h2>Recent complaints</h2><a class="small" href="<?= url('admin/complaints') ?>">All complaints</a></div>
  <?php if (!$recentComplaints): ?><p class="small text-muted-2 mb-0">No complaints recorded.</p><?php else: ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead><tr><th>Reference</th><th>Subject</th><th>Priority</th><th>Status</th><th>Filed</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recentComplaints as $complaint): ?>
            <tr>
              <td class="mono"><?= e($complaint['reference_no']) ?></td>
              <td><?= e($complaint['subject']) ?></td>
              <td><span class="badge <?= $complaint['priority'] === 'urgent' ? 'badge-danger' : 'badge-muted' ?>"><?= e(humanise($complaint['priority'])) ?></span></td>
              <td><span class="badge <?= status_class($complaint['status']) ?>"><?= e(humanise($complaint['status'])) ?></span></td>
              <td><?= e(fmt_date($complaint['created_at'])) ?></td>
              <td><a class="small" href="<?= url('admin/complaints/' . $complaint['id']) ?>">Open</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
