<?php /** @var array $competition, $results; @var int $registered */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow"><?= e($competition['category'] ?: 'Competition') ?> · <?= e(humanise($competition['mode'])) ?></span>
    <h1><?= e($competition['title']) ?></h1>
    <p><?= e(fmt_date($competition['start_date'])) ?><?= $competition['end_date'] ? ' – ' . e(fmt_date($competition['end_date'])) : '' ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('competitions') ?>">Competitions</a><span>/</span><span><?= e($competition['title']) ?></span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <h2 class="mb-3">About this competition</h2>
        <div class="article-body"><?= nl2br(e((string) $competition['description'])) ?></div>
        <?php if ($competition['eligibility']): ?>
          <h3 class="mt-4">Eligibility</h3>
          <div class="article-body"><?= nl2br(e((string) $competition['eligibility'])) ?></div>
        <?php endif; ?>
        <?php if ($competition['rules']): ?>
          <h3 class="mt-4">Rules</h3>
          <div class="article-body"><?= nl2br(e((string) $competition['rules'])) ?></div>
        <?php endif; ?>

        <?php if ($results): ?>
          <h3 class="mt-5">Published results</h3>
          <div class="table-wrap">
            <table class="table-aisu">
              <thead><tr><th>Rank</th><th>Participant</th><th>Institution</th><th>Score</th><th>Time taken</th><th>Award</th><th>Certificate</th></tr></thead>
              <tbody>
                <?php foreach ($results as $result): ?>
                  <?php
                    $pos = (int) $result['position'];
                    $medal = $pos === 1 ? 'badge-success' : ($pos === 2 ? 'badge-info' : ($pos === 3 ? 'badge-warning' : 'badge-navy'));
                    $time = isset($result['time_taken_seconds']) && $result['time_taken_seconds'] !== null
                      ? sprintf('%d:%02d', (int) floor((int)$result['time_taken_seconds'] / 60), (int)$result['time_taken_seconds'] % 60)
                      : '—';
                  ?>
                  <tr>
                    <td><span class="badge <?= $medal ?>"><?= e(ordinal($pos)) ?></span></td>
                    <td><?= e($result['participant_name'] ?? '—') ?></td>
                    <td><?= e($result['institution_name'] ?? '—') ?></td>
                    <td><?= isset($result['score']) && $result['score'] !== null ? e((string) $result['score']) : '—' ?></td>
                    <td class="mono"><?= e($time) ?></td>
                    <td><?= e($result['award'] ?? '—') ?></td>
                    <td class="mono"><?= e($result['certificate_no'] ?? '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <div class="section-label">Key details</div>
          <ul class="list-unstyled small mb-3">
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Status</span><span class="badge <?= status_class($competition['status']) ?>"><?= e(humanise($competition['status'])) ?></span></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Mode</span><strong><?= e(humanise($competition['mode'])) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Venue</span><strong><?= e($competition['venue'] ?: 'Online') ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Registration closes</span><strong><?= e(fmt_datetime($competition['registration_deadline'])) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Fee</span><strong><?= (float) $competition['fee'] > 0 ? e(money($competition['fee'])) : 'Free' ?></strong></li>
            <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Registered</span><strong><?= (int) $registered ?><?= $competition['max_participants'] ? ' / ' . (int) $competition['max_participants'] : '' ?></strong></li>
          </ul>
          <?php if ($competition['status'] === 'published'): ?>
            <a class="btn btn-brand w-100" href="<?= url('competitions/' . $competition['slug'] . '/register') ?>">Register now</a>
            <a class="btn btn-outline-navy w-100 mt-2" href="<?= url('competitions/' . $competition['slug'] . '/submit') ?>">Submit an entry</a>
          <?php else: ?>
            <div class="note">Registration is closed for this competition.</div>
          <?php endif; ?>
        </div>
        <div class="panel mt-4" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <h3 style="font-size:.95rem">Fair evaluation</h3>
          <p class="small mb-0">Entries are scored by assigned evaluators. Scores and remarks are retained in the system for audit.</p>
        </div>
      </aside>
    </div>
  </div>
</section>
