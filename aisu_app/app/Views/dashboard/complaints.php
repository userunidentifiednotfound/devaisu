<?php /** @var array $complaints */ ?>
<div class="dash-panel">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h6 mb-0">My complaints</h2>
    <a class="btn btn-sm btn-brand" href="<?= url('complaints') ?>">File a complaint</a>
  </div>
  <?php if (!$complaints): ?>
    <div class="empty-state"><i class="fa-solid fa-shield-halved"></i><p class="mb-0">No complaints are linked to this e-mail address.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead><tr><th>Reference</th><th>Subject</th><th>Category</th><th>Status</th><th>Filed</th></tr></thead>
        <tbody>
          <?php foreach ($complaints as $complaint): ?>
            <tr>
              <td class="mono"><?= e($complaint['reference_no']) ?></td>
              <td><?= e($complaint['subject']) ?></td>
              <td><?= e(humanise($complaint['category'])) ?></td>
              <td><span class="badge <?= status_class($complaint['status']) ?>"><?= e(humanise($complaint['status'])) ?></span></td>
              <td><?= e(fmt_date($complaint['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <a class="btn btn-outline-navy btn-sm mt-3" href="<?= url('complaints/track') ?>">Track a complaint</a>
  <?php endif; ?>
</div>
