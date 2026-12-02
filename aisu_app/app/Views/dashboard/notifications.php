<?php /** @var array $notifications */ ?>
<div class="dash-panel">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h6 mb-0">Notifications</h2>
    <form method="post" action="<?= url('dashboard/notifications/read') ?>">
      <?= csrf_field() ?>
      <button class="btn btn-sm btn-outline-navy" type="submit">Mark all as read</button>
    </form>
  </div>
  <?php if (!$notifications): ?>
    <div class="empty-state"><i class="fa-regular fa-bell"></i><p class="mb-0">No notifications yet.</p></div>
  <?php else: ?>
    <div class="d-grid gap-2">
      <?php foreach ($notifications as $notification): ?>
        <div class="border rounded-3 p-3 <?= (int) $notification['is_read'] === 0 ? 'bg-cream-2' : '' ?>">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
              <strong style="font-size:.9rem"><?= e($notification['title']) ?></strong>
              <div class="small text-muted-2"><?= e($notification['message']) ?></div>
              <?php if ($notification['link']): ?><a class="small" href="<?= url($notification['link']) ?>">Open</a><?php endif; ?>
            </div>
            <small class="text-muted-2 text-nowrap"><?= e(fmt_datetime($notification['created_at'])) ?></small>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
