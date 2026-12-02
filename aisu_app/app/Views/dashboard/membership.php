<?php /** @var array $user, $history, $renewals; @var array|null $membership, $student */ ?>
<div class="row g-4">
  <div class="col-lg-7">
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
          <div><span>Joined</span><strong><?= e(fmt_date($membership['joined_on'])) ?></strong></div>
        </div>
      </div>
      <div class="dash-panel mt-4">
        <h2 class="h6 mb-3">Membership details</h2>
        <ul class="list-unstyled small mb-0">
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Membership number</span><strong class="mono"><?= e($membership['membership_no']) ?></strong></li>
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Designation</span><strong><?= e($membership['designation'] ?: 'Member') ?></strong></li>
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Renewals</span><strong><?= (int) $membership['renewal_count'] ?></strong></li>
          <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Status</span><span class="badge <?= status_class($membership['status']) ?>"><?= e(humanise($membership['status'])) ?></span></li>
        </ul>
        <div class="note mt-3">Renewal is processed by the state or national office. Contact them before your validity date to avoid a lapse.</div>
        <a class="btn btn-outline-navy btn-sm mt-3" href="<?= url('contact') ?>">Request renewal</a>
      </div>
    <?php elseif ($student): ?>
      <div class="dash-panel">
        <h2 class="h6 mb-3">Student membership</h2>
        <ul class="list-unstyled small mb-0">
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Membership number</span><strong class="mono"><?= e($student['membership_no']) ?></strong></li>
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Course</span><strong><?= e($student['course'] ?: '—') ?></strong></li>
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Valid until</span><strong><?= e(fmt_date($student['valid_until'])) ?></strong></li>
          <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Status</span><span class="badge <?= status_class($student['status']) ?>"><?= e(humanise($student['status'])) ?></span></li>
        </ul>
      </div>
    <?php else: ?>
      <div class="dash-panel empty-state">
        <i class="fa-solid fa-id-card"></i>
        <p>No membership record is linked to your account yet.</p>
        <a class="btn btn-brand" href="<?= url('join') ?>">Apply for membership</a>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <div class="dash-panel">
      <h2 class="h6">Role history</h2>
      <?php if (!$history): ?>
        <p class="small text-muted-2 mb-0">No roles recorded yet.</p>
      <?php else: ?>
        <ul class="timeline mt-3">
          <?php foreach ($history as $entry): ?>
            <li>
              <strong><?= e($entry['role_title']) ?></strong>
              <span><?= e(humanise($entry['level'])) ?> · <?= e(fmt_date($entry['start_date'])) ?><?= $entry['end_date'] ? ' – ' . e(fmt_date($entry['end_date'])) : ' – present' ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <div class="dash-panel mt-4">
      <h2 class="h6">Renewals</h2>
      <?php if (!$renewals): ?>
        <p class="small text-muted-2 mb-0">No renewals recorded.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table-aisu">
            <thead><tr><th>Date</th><th>Valid until</th><th>Fee</th></tr></thead>
            <tbody>
              <?php foreach ($renewals as $renewal): ?>
                <tr><td><?= e(fmt_date($renewal['renewed_on'])) ?></td><td><?= e(fmt_date($renewal['valid_until'])) ?></td><td><?= e(money($renewal['fee_amount'])) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
