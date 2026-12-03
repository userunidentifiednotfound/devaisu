<?php
/** @var array $def, $pager, $lookups, $filters; @var string $slug, $query, $sort, $dir */
$canCreate = can($def['create_permission'] ?? $def['permission']);
$canEdit = can($def['edit_permission'] ?? $def['permission']);
$canDelete = can($def['delete_permission'] ?? $def['permission']);
$filters = $filters ?? [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title"><?= e($def['title']) ?></h1>
    <p class="small text-muted-2 mb-0"><?= number_format($pager['total']) ?> record<?= $pager['total'] === 1 ? '' : 's' ?><?= !empty($def['read_only']) ? ' · read-only' : '' ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if (can('exports.run')): ?>
      <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/export/' . $slug) ?>?<?= http_build_query($_GET) ?>"><i class="fa-solid fa-file-csv me-1"></i>Export</a>
    <?php endif; ?>
    <?php if ($canCreate && empty($def['read_only']) && empty($def['no_create'])): ?>
      <a class="btn btn-sm btn-brand" href="<?= url('admin/' . $slug . '/create') ?>"><i class="fa-solid fa-plus me-1"></i>Add <?= e($def['singular']) ?></a>
    <?php endif; ?>
  </div>
</div>

<div class="panel mb-3">
  <form class="admin-filters" method="get" action="<?= url('admin/' . $slug) ?>">
    <input class="form-control form-control-sm" style="max-width:280px" type="search" name="q" value="<?= attr($query) ?>" placeholder="Search <?= e(strtolower($def['title'])) ?>…" aria-label="Search">
    <?php foreach ($def['filters'] ?? [] as $column => $options): ?>
      <?php
      if (is_callable($options)) {
          $options = $options();
      }
      $selected = $filters[$column] ?? '';
      ?>
      <select class="form-select form-select-sm" name="filter[<?= attr($column) ?>]" aria-label="<?= e(humanise($column)) ?>">
        <option value="">All <?= e(humanise($column)) ?></option>
        <?php if (!is_array($options)) { $options = []; } ?>
        <?php $isList = array_is_list($options); ?>
        <?php foreach ($options as $key => $label): ?>
          <?php
          if ($isList) {
              $value = $label;
              $labelText = humanise((string) $label);
          } else {
              $value = $key;
              $labelText = (string) $label;
          }
          ?>
          <option value="<?= attr((string) $value) ?>" <?= (string) $selected === (string) $value ? 'selected' : '' ?>><?= e($labelText) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endforeach; ?>
    <button class="btn btn-sm btn-navy" type="submit">Filter</button>
    <?php if ($query !== '' || array_filter($filters)): ?><a class="btn btn-sm btn-outline-navy" href="<?= url('admin/' . $slug) ?>">Clear</a><?php endif; ?>
  </form>
</div>

<div class="table-wrap">
  <table class="table-aisu">
    <thead>
      <tr>
        <?php foreach ($def['columns'] as $key => $column): ?>
          <?php
          $isSortable = !in_array($column['type'] ?? '', ['image', 'badge', 'bool'], true);
          $nextDir = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
          ?>
          <th>
            <?php if ($isSortable): ?>
              <a href="<?= url('admin/' . $slug) ?>?<?= http_build_query(array_merge($_GET, ['sort' => $key, 'dir' => $nextDir])) ?>" class="text-navy">
                <?= e($column['label']) ?><?php if ($sort === $key): ?> <i class="fa-solid fa-caret-<?= $dir === 'asc' ? 'up' : 'down' ?>"></i><?php endif; ?>
              </a>
            <?php else: ?>
              <?= e($column['label']) ?>
            <?php endif; ?>
          </th>
        <?php endforeach; ?>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$pager['items']): ?>
        <tr><td colspan="<?= count($def['columns']) + 1 ?>"><div class="empty-state"><i class="fa-regular fa-folder-open"></i>No records match your filters.</div></td></tr>
      <?php endif; ?>
      <?php foreach ($pager['items'] as $row): ?>
        <tr>
          <?php foreach ($def['columns'] as $key => $column): ?>
            <?php $value = $row[$key] ?? null; $type = $column['type'] ?? 'text'; ?>
            <td>
              <?php if ($type === 'badge'): ?>
                <span class="badge <?= status_class((string) $value) ?>"><?= e(humanise((string) $value)) ?></span>
              <?php elseif ($type === 'date'): ?>
                <?= e(fmt_date((string) $value)) ?>
              <?php elseif ($type === 'datetime'): ?>
                <?= e(fmt_datetime((string) $value)) ?>
              <?php elseif ($type === 'bool'): ?>
                <span class="badge <?= $value ? 'badge-success' : 'badge-muted' ?>"><?= $value ? 'Yes' : 'No' ?></span>
              <?php elseif ($type === 'money'): ?>
                <?= e(money($value)) ?>
              <?php elseif ($type === 'humanise'): ?>
                <?= e(humanise((string) $value)) ?>
              <?php elseif ($type === 'lookup'): ?>
                <?= e($lookups[$column['lookup']][$value] ?? ($value ? '#' . $value : '—')) ?>
              <?php elseif ($type === 'user'): ?>
                <?= e($lookups['__users'][$value] ?? ($value ? 'User #' . $value : 'System')) ?>
              <?php elseif ($type === 'image'): ?>
                <?php if ($value): ?><img src="<?= upload_url((string) $value) ?>" alt="" width="42" height="42" style="object-fit:cover;border-radius:8px"><?php else: ?><span class="text-muted-2 small">—</span><?php endif; ?>
              <?php else: ?>
                <?= e(mb_strimwidth((string) $value, 0, 70, '…')) ?>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="text-end text-nowrap">
            <?php if ($slug === 'competitions'): ?>
              <a class="btn btn-sm btn-brand" href="<?= url('admin/competitions/' . $row['id'] . '/manage') ?>">Manage</a>
            <?php endif; ?>
            <?php if ($slug === 'users'): ?>
              <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/users/' . $row['id'] . '/roles') ?>">Roles</a>
            <?php endif; ?>
            <?php if ($slug === 'petitions'): ?>
              <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/petitions/' . $row['id']) ?>">Open</a>
            <?php endif; ?>
            <?php if ($canEdit && empty($def['read_only'])): ?>
              <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/' . $slug . '/' . $row['id'] . '/edit') ?>">Edit</a>
            <?php endif; ?>
            <?php if ($canDelete && empty($def['read_only'])): ?>
              <form class="d-inline" method="post" action="<?= url('admin/' . $slug . '/' . $row['id'] . '/delete') ?>" data-confirm="Delete this <?= attr(strtolower($def['singular'])) ?>? This cannot be undone.">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-navy text-danger" type="submit"><i class="fa-regular fa-trash-can"></i></button>
              </form>
            <?php endif; ?>
            <?php if ($slug === 'certificates' && ($row['status'] ?? '') === 'issued' && can('certificates.view')): ?>
              <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/certificates/' . $row['id'] . '/pdf') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-download"></i></a>
            <?php endif; ?>
            <?php if ($slug === 'primary-members' && can('members.edit')): ?>
              <form class="d-inline" method="post" action="<?= url('admin/primary-members/' . $row['id'] . '/renew') ?>" data-confirm="Renew this membership for another term?">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-brand" type="submit">Renew</button>
              </form>
              <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/primary-members/' . $row['id'] . '/card') ?>" target="_blank" rel="noopener">Card</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
  <small class="text-muted-2">Showing <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> of <?= number_format($pager['total']) ?></small>
  <?= paginate_links($pager, url('admin/' . $slug) . '?' . http_build_query(array_diff_key($_GET, ['page' => '']))) ?>
</div>
