<?php /** @var array $results */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Merit lists</span>
    <h1>Results</h1>
    <p>Published results of AISU competitions. Only reviewed and released results are shown.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('gallery') ?>">Gallery</a><span>/</span><span>Results</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (!$results): ?>
      <div class="panel empty-state"><i class="fa-solid fa-trophy"></i>No results have been published yet.</div>
    <?php else: ?>
      <?php
      $grouped = [];
      foreach ($results as $row) {
          $grouped[$row['competition_title']][] = $row;
      }
      foreach ($grouped as $competition => $rows): ?>
        <div class="panel mb-4">
          <div class="panel-head">
            <h2><?= e($competition) ?></h2>
            <a class="btn btn-sm btn-outline-navy" href="<?= url('competitions/' . $rows[0]['competition_slug']) ?>">Competition details</a>
          </div>
          <div class="table-wrap">
            <table class="table-aisu">
              <thead><tr><th>Rank</th><th>Participant</th><th>Institution</th><th>Score</th><th>Time taken</th><th>Award</th><th>Certificate No.</th></tr></thead>
              <tbody>
              <?php foreach ($rows as $row): ?>
                <?php
                  $pos = (int) $row['position'];
                  $medal = $pos === 1 ? 'badge-success' : ($pos === 2 ? 'badge-info' : ($pos === 3 ? 'badge-warning' : 'badge-navy'));
                  $time = isset($row['time_taken_seconds']) && $row['time_taken_seconds'] !== null
                    ? sprintf('%d:%02d', (int) floor((int)$row['time_taken_seconds'] / 60), (int)$row['time_taken_seconds'] % 60)
                    : '—';
                ?>
                <tr>
                  <td><span class="badge <?= $medal ?>"><?= e(ordinal($pos)) ?></span></td>
                  <td><?= e($row['participant_name'] ?? '—') ?></td>
                  <td><?= e($row['institution_name'] ?? '—') ?></td>
                  <td><?= $row['score'] !== null ? e((string) $row['score']) : '—' ?></td>
                  <td class="mono"><?= e($time) ?></td>
                  <td><?= e($row['award'] ?? '—') ?></td>
                  <td class="mono"><?= e($row['certificate_no'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
