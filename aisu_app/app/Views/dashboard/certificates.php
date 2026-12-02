<?php /** @var array $certificates */ ?>
<div class="dash-panel">
  <h2 class="h6 mb-3">Certificates</h2>
  <?php if (!$certificates): ?>
    <div class="empty-state"><i class="fa-solid fa-certificate"></i><p class="mb-3">No certificates have been issued to your account yet.</p><a class="btn btn-brand btn-sm" href="<?= url('competitions') ?>">Explore competitions</a></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead><tr><th>Certificate No.</th><th>Programme</th><th>Type</th><th>Issued</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($certificates as $certificate): ?>
            <tr>
              <td class="mono"><?= e($certificate['certificate_no']) ?></td>
              <td><?= e($certificate['program_name']) ?></td>
              <td><?= e($certificate['certificate_type']) ?></td>
              <td><?= e(fmt_date($certificate['issue_date'])) ?></td>
              <td><span class="badge <?= status_class($certificate['status']) ?>"><?= e(humanise($certificate['status'])) ?></span></td>
              <td>
                <?php if ($certificate['status'] === 'issued'): ?>
                  <a class="btn btn-sm btn-outline-brand" href="<?= url('certificates/' . $certificate['certificate_no'] . '/download') ?>">Download</a>
                <?php else: ?>
                  <span class="small text-muted-2">Revoked</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="form-text mt-3 mb-0">Anyone can confirm a certificate at <a href="<?= url('verify') ?>">the verification page</a> using its number or verification code.</p>
  <?php endif; ?>
</div>
