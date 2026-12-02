<?php
/** @var int $year, $month; @var array $years, $rows, $yearlyRows, $totals, $selected, $recent; @var float $maxMonthly */
$monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$selectedName = $monthNames[$month] ?? '';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Finance</h1>
    <p class="small text-muted-2 mb-0">Income and expenditure for <?= (int) $year ?>. Event payments are counted automatically when a registration is paid.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/finance-entries') ?>"><i class="fa-solid fa-list me-1"></i>All entries</a>
    <?php if (can('settings.manage')): ?>
      <a class="btn btn-sm btn-brand" href="<?= url('admin/finance-entries/create') ?>"><i class="fa-solid fa-plus me-1"></i>Add entry</a>
    <?php endif; ?>
  </div>
</div>

<form class="panel mb-3" method="get" action="<?= url('admin/finance') ?>">
  <div class="row g-2 align-items-end">
    <div class="col-sm-4 col-lg-3">
      <label class="form-label" for="finance-year">Year</label>
      <select class="form-select" id="finance-year" name="year">
        <?php foreach ($years as $option): ?>
          <option value="<?= (int) $option ?>" <?= (int) $option === $year ? 'selected' : '' ?>><?= (int) $option ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-4 col-lg-3">
      <label class="form-label" for="finance-month">Month summary</label>
      <select class="form-select" id="finance-month" name="month">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>><?= e($monthNames[$m]) ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="col-sm-4 col-lg-2">
      <button class="btn btn-navy w-100" type="submit">View</button>
    </div>
  </div>
</form>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="metric"><span>Total income · <?= (int) $year ?></span><strong><?= e(money($totals['total_income'])) ?></strong>
      <small class="text-muted-2">Event <?= e(money($totals['event'], '')) ?> · Other <?= e(money($totals['income'], '')) ?></small></div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="metric"><span>Expenditure · <?= (int) $year ?></span><strong><?= e(money($totals['expense'])) ?></strong></div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="metric"><span>Net balance · <?= (int) $year ?></span><strong class="<?= $totals['net'] < 0 ? 'text-danger' : '' ?>"><?= e(money($totals['net'])) ?></strong></div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="metric"><span><?= e($selectedName) ?> net</span><strong class="<?= $selected['net'] < 0 ? 'text-danger' : '' ?>"><?= e(money($selected['net'])) ?></strong>
      <small class="text-muted-2">Income <?= e(money($selected['total_income'], '')) ?> · Spent <?= e(money($selected['expense'], '')) ?></small></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel">
      <div class="panel-head"><h2>Monthly breakdown · <?= (int) $year ?></h2></div>
      <div class="table-wrap">
        <table class="table-aisu">
          <thead>
            <tr><th>Month</th><th class="text-end">Event payments</th><th class="text-end">Other income</th><th class="text-end">Expenditure</th><th class="text-end">Net</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <tr <?= $row['month'] === $month ? 'style="background:#FFF1E6"' : '' ?>>
                <td><?= e($monthNames[$row['month']]) ?></td>
                <td class="text-end"><?= e(money($row['event'])) ?></td>
                <td class="text-end"><?= e(money($row['income'])) ?></td>
                <td class="text-end"><?= e(money($row['expense'])) ?></td>
                <td class="text-end <?= $row['net'] < 0 ? 'text-danger' : '' ?>"><strong><?= e(money($row['net'])) ?></strong></td>
              </tr>
              <tr <?= $row['month'] === $month ? 'style="background:#FFF1E6"' : '' ?>>
                <td colspan="5" style="padding-top:0">
                  <div class="d-flex gap-1 align-items-center" aria-hidden="true">
                    <div style="height:6px;border-radius:3px;background:#F47716;width:<?= round(($row['total_income'] / $maxMonthly) * 100, 1) ?>%"></div>
                    <div style="height:6px;border-radius:3px;background:#202D4C;width:<?= round(($row['expense'] / $maxMonthly) * 100, 1) ?>%"></div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="small text-muted-2 mt-2 mb-0"><span class="badge" style="background:#F47716">&nbsp;</span> income <span class="badge" style="background:#202D4C">&nbsp;</span> expenditure</p>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="panel">
      <div class="panel-head"><h2>Yearly totals</h2></div>
      <div class="table-wrap">
        <table class="table-aisu">
          <thead><tr><th>Year</th><th class="text-end">Income</th><th class="text-end">Expenditure</th><th class="text-end">Net</th></tr></thead>
          <tbody>
            <?php foreach ($yearlyRows as $row): ?>
              <tr>
                <td><?= (int) $row['year'] ?></td>
                <td class="text-end"><?= e(money($row['total_income'])) ?></td>
                <td class="text-end"><?= e(money($row['expense'])) ?></td>
                <td class="text-end <?= $row['net'] < 0 ? 'text-danger' : '' ?>"><strong><?= e(money($row['net'])) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="small text-muted-2 mt-2 mb-0">Event payments are recorded from paid event registrations; everything else is entered manually.</p>
    </div>
  </div>
</div>

<div class="panel mt-4">
  <div class="panel-head"><h2>Recent entries</h2></div>
  <?php if (!$recent): ?>
    <div class="empty-state"><i class="fa-solid fa-receipt"></i>No income or expenditure has been recorded yet.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-aisu">
        <thead><tr><th>Date</th><th>Type</th><th>Category</th><th>Description</th><th class="text-end">Amount</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recent as $entry): ?>
            <tr>
              <td><?= e(fmt_date($entry['entry_date'])) ?></td>
              <td><span class="badge <?= status_class($entry['entry_type']) ?>"><?= e(humanise($entry['entry_type'])) ?></span></td>
              <td><?= e(humanise($entry['category'])) ?></td>
              <td><?= e($entry['title']) ?></td>
              <td class="text-end"><?= e(money($entry['amount'])) ?></td>
              <td class="text-end">
                <?php if (can('settings.manage')): ?>
                  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/finance-entries/' . $entry['id'] . '/edit') ?>">Edit</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
