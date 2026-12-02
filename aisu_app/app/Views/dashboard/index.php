<?php /** @var array $user, $applications, $notifications, $certificates; @var array|null $membership, $student; @var int $unread */ ?>
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-tile">
      <span>Membership</span>
      <strong style="font-size:1.05rem" class="mono"><?= e($membership['membership_no'] ?? ($student['membership_no'] ?? 'Not issued')) ?></strong>
      <small><?= $membership ? 'Valid until ' . e(fmt_date($membership['valid_until'])) : ($student ? 'Valid until ' . e(fmt_date($student['valid_until'])) : 'Apply to become a member') ?></small>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3"><div class="stat-tile"><span>Applications</span><strong><?= count($applications) ?></strong><small>recent submissions</small></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat-tile"><span>Certificates</span><strong><?= count($certificates) ?></strong><small>issued to you</small></div></div>
  <div class="col-sm-6 col-xl-3"><div class="stat-tile"><span>Notifications</span><strong><?= (int) $unread ?></strong><small>unread</small></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="dash-panel">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Membership card</h2>
        <?php if ($membership): ?><a class="small" href="<?= url('dashboard/membership') ?>">Details</a><?php endif; ?>
      </div>
      <?php if ($membership): ?>
        <div class="membership-card">
          <div class="mc-top">
            <div>
              <div class="mc-org">All India Students Union</div>
              <h3><?= e($membership['full_name']) ?></h3>
              <div class="mc-no"><?= e($membership['membership_no']) ?></div>
            </div>
            <span class="badge <?= status_class($membership['status']) ?>"><?= e(humanise($membership['status'])) ?></span>
          </div>
          <div class="mc-meta">
            <div><span>Valid from</span><strong><?= e(fmt_date($membership['valid_from'])) ?></strong></div>
            <div><span>Valid until</span><strong><?= e(fmt_date($membership['valid_until'])) ?></strong></div>
            <div><span>State</span><strong><?= e((string) ($membership['state_name'] ?? '—')) ?></strong></div>
          </div>
        </div>
      <?php elseif ($student): ?>
        <div class="membership-card">
          <div class="mc-top">
            <div>
              <div class="mc-org">Student membership</div>
              <h3><?= e($student['full_name']) ?></h3>
              <div class="mc-no"><?= e($student['membership_no']) ?></div>
            </div>
            <span class="badge <?= status_class($student['status']) ?>"><?= e(humanise($student['status'])) ?></span>
          </div>
          <div class="mc-meta">
            <div><span>Valid from</span><strong><?= e(fmt_date($student['valid_from'])) ?></strong></div>
            <div><span>Valid until</span><strong><?= e(fmt_date($student['valid_until'])) ?></strong></div>
            <div><span>Course</span><strong><?= e((string) ($student['course'] ?? '—')) ?></strong></div>
          </div>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <i class="fa-solid fa-id-card"></i>
          <p class="mb-3">You do not have an active membership yet.</p>
          <a class="btn btn-brand" href="<?= url('join') ?>">Apply for membership</a>
        </div>
      <?php endif; ?>
    </div>

    <div class="dash-panel mt-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Recent applications</h2>
        <a class="small" href="<?= url('dashboard/applications') ?>">All applications</a>
      </div>
      <?php if (!$applications): ?>
        <p class="small text-muted-2 mb-0">No applications yet. <a href="<?= url('join') ?>">Start one now</a>.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table-aisu">
            <thead><tr><th>Reference</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($applications as $application): ?>
                <tr>
                  <td class="mono"><?= e($application['application_no']) ?></td>
                  <td><?= e(humanise($application['membership_type'])) ?></td>
                  <td><span class="badge <?= status_class($application['status']) ?>"><?= e(humanise($application['status'])) ?></span></td>
                  <td><?= e(fmt_date($application['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="dash-panel">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Notifications</h2>
        <a class="small" href="<?= url('dashboard/notifications') ?>">All</a>
      </div>
      <?php if (!$notifications): ?>
        <p class="small text-muted-2 mb-0">Nothing new.</p>
      <?php else: ?>
        <div class="d-grid gap-2">
          <?php foreach ($notifications as $notification): ?>
            <div class="border rounded-3 p-2 px-3 <?= (int) $notification['is_read'] === 0 ? 'bg-cream-2' : '' ?>">
              <strong class="d-block" style="font-size:.85rem"><?= e($notification['title']) ?></strong>
              <small class="text-muted-2"><?= e($notification['message']) ?></small>
              <?php if ($notification['link']): ?><a class="small d-block mt-1" href="<?= url($notification['link']) ?>">Open</a><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="dash-panel mt-4">
      <h2 class="h6">Quick links</h2>
      <div class="d-grid gap-2 mt-2">
        <a class="btn btn-outline-navy btn-sm text-start" href="<?= url('join/innovation') ?>"><i class="fa-solid fa-lightbulb me-2"></i>Submit an innovation proposal</a>
        <a class="btn btn-outline-navy btn-sm text-start" href="<?= url('quiz') ?>"><i class="fa-solid fa-stopwatch me-2"></i>Join a quiz room</a>
        <a class="btn btn-outline-navy btn-sm text-start" href="<?= url('complaints') ?>"><i class="fa-solid fa-shield-halved me-2"></i>File a complaint</a>
        <a class="btn btn-outline-navy btn-sm text-start" href="<?= url('internships') ?>"><i class="fa-solid fa-briefcase me-2"></i>Browse internships</a>
      </div>
    </div>
  </div>
</div>
