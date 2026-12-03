<?php
/** @var array $competition, $rows, $errors */
$oldPositions = old('position', []);
$oldScores = old('score', []);
$oldTimes = old('time', []);
$oldAwards = old('award', []);
$oldPositions = is_array($oldPositions) ? $oldPositions : [];
$oldScores = is_array($oldScores) ? $oldScores : [];
$oldTimes = is_array($oldTimes) ? $oldTimes : [];
$oldAwards = is_array($oldAwards) ? $oldAwards : [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Submit Results</h1>
    <p class="small text-muted-2 mb-0"><?= e($competition['title']) ?> · enter scores and rankings, then declare winners.</p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/competitions/' . $competition['id'] . '/manage') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Manage</a>
</div>

<?php $rowErrors = array_filter($errors ?? [], static fn ($key): bool => str_starts_with((string) $key, 'row_'), ARRAY_FILTER_USE_KEY); ?>
<?php if ($rowErrors): ?>
  <div class="alert alert-danger">
    <strong>Nothing was saved.</strong> Fix the highlighted rows and try again.
    <ul class="mb-0 mt-2">
      <?php foreach ($rowErrors as $message): ?><li><?= e((string) $message) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if (!$rows): ?>
  <div class="empty-state"><i class="fa-solid fa-users-slash"></i>No registrations for this competition yet.</div>
<?php else: ?>
  <form method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/results') ?>" data-once>
    <?= csrf_field() ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead>
          <tr><th>Registration</th><th>Participant / Team</th><th>Institution</th><th style="width:110px">Position</th><th style="width:120px">Score</th><th style="width:130px">Time (sec)</th><th style="width:160px">Award</th><th>Published</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): $id = (int) $row['id']; ?>
            <tr class="<?= isset($rowErrors['row_' . $id]) ? 'table-danger' : '' ?>">
              <td class="mono"><?= e((string) $row['registration_no']) ?></td>
              <td>
                <?= e((string) $row['participant_name']) ?>
                <?php if (!empty($row['team_name'])): ?><br><small class="text-muted-2">Team: <?= e((string) $row['team_name']) ?></small><?php endif; ?>
              </td>
              <td><?= e((string) ($row['institution_name'] ?? '—')) ?></td>
              <td><input class="form-control form-control-sm" type="number" min="0" name="position[<?= $id ?>]" value="<?= attr((string) ($oldPositions[$id] ?? (($row['position'] ?? 0) ?: ''))) ?>"></td>
              <td><input class="form-control form-control-sm" type="number" step="0.01" name="score[<?= $id ?>]" value="<?= attr((string) ($oldScores[$id] ?? ($row['score'] ?? ''))) ?>"></td>
              <td><input class="form-control form-control-sm" type="number" min="0" name="time[<?= $id ?>]" value="<?= attr((string) ($oldTimes[$id] ?? ($row['time_taken_seconds'] ?? ''))) ?>"></td>
              <td><input class="form-control form-control-sm" name="award[<?= $id ?>]" maxlength="120" value="<?= attr((string) ($oldAwards[$id] ?? ($row['award'] ?? ''))) ?>"></td>
              <td><?= !empty($row['published_at']) ? '<span class="badge badge-success">Published</span>' : '<span class="badge badge-muted">Draft</span>' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
      <p class="small text-muted-2 mb-0">Leave a row blank to skip it. Declare Winners ranks by score (highest first), then time (lowest first).</p>
      <button class="btn btn-brand" type="submit">Save results</button>
    </div>
  </form>
<?php endif; ?>
