<?php /** @var array $events; @var bool $paymentsReady */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Calendar</span>
    <h1>Events</h1>
    <p>Conferences, workshops, webinars and national programmes organised by AISU and its state units.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Events</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (!$events): ?>
      <div class="panel empty-state"><i class="fa-regular fa-calendar"></i>No events have been published yet.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($events as $event): ?>
          <?php $fee = round((float) ($event['fee'] ?? 0), 2); ?>
          <div class="col-md-6">
            <div class="card-aisu h-100">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="badge badge-navy"><?= e(humanise($event['event_type'])) ?></span>
                <span class="badge <?= status_class($event['status']) ?>"><?= e(humanise($event['status'])) ?></span>
              </div>
              <h3><?= e($event['title']) ?></h3>
              <p class="small"><?= e(mb_strimwidth(strip_tags((string) $event['description']), 0, 160, '…')) ?></p>
              <ul class="list-unstyled small text-muted-2 mb-3">
                <li><i class="fa-regular fa-calendar me-2"></i><?= e(fmt_datetime($event['start_at'])) ?><?= $event['end_at'] ? ' – ' . e(fmt_datetime($event['end_at'])) : '' ?></li>
                <li><i class="fa-solid fa-location-dot me-2"></i><?= e($event['venue'] ?: humanise($event['mode'])) ?></li>
                <?php if ($fee > 0): ?>
                  <li><i class="fa-solid fa-indian-rupee-sign me-2"></i>Registration fee <?= e(money($fee)) ?><?= (int) ($event['paid_registrations'] ?? 0) > 0 ? ' · ' . (int) $event['paid_registrations'] . ' registered' : '' ?></li>
                <?php endif; ?>
              </ul>
              <?php if ($fee > 0 && $paymentsReady): ?>
                <a class="btn btn-sm btn-brand" href="<?= url('events/' . $event['slug'] . '/register') ?>">Pay &amp; register <i class="fa-solid fa-arrow-right-long"></i></a>
              <?php elseif ($fee > 0): ?>
                <span class="badge badge-warning">Online payment coming soon — contact the national office</span>
              <?php elseif ($event['registration_link']): ?>
                <a class="btn btn-sm btn-outline-brand" href="<?= attr($event['registration_link']) ?>" rel="noopener">Registration details</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
