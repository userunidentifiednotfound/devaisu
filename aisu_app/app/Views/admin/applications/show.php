<?php /** @var array $application, $history, $statuses; @var array|null $membership */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Application <?= e($application['application_no']) ?></h1>
    <p class="small text-muted-2 mb-0"><?= e(humanise($application['membership_type'])) ?> membership · submitted <?= e(fmt_datetime($application['created_at'])) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/applications') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Back</a>
    <a class="btn btn-sm btn-brand" href="<?= url('admin/applications/' . $application['id'] . '/pdf') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1"></i>Application PDF</a>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel">
      <div class="panel-head"><h2>Applicant</h2><span class="badge <?= status_class($application['status']) ?>"><?= e(humanise($application['status'])) ?></span></div>
      <div class="row g-3 small">
        <?php
        $rows = [
            'Full name' => $application['full_name'],
            "Father's name" => $application['father_name'],
            "Mother's name" => $application['mother_name'],
            'Date of birth' => fmt_date((string) $application['dob']),
            'Gender' => humanise((string) $application['gender']),
            'Category' => $application['category'],
            'E-mail' => $application['email'],
            'Mobile' => $application['mobile'],
            'Alternate mobile' => $application['alt_mobile'],
            'State' => $application['state_name'],
            'District' => $application['district_name'],
            'Institution' => $application['institution_name'],
            'Course' => $application['course'],
            'Year of study' => $application['year_of_study'],
            'Student ID' => $application['student_id_no'],
            'Position of interest' => $application['position_interested'],
            'IP address' => $application['ip_address'],
        ];
        foreach ($rows as $label => $value): ?>
          <div class="col-md-6"><span class="text-muted-2 d-block"><?= e($label) ?></span><strong><?= e((string) ($value ?: '—')) ?></strong></div>
        <?php endforeach; ?>
      </div>
      <?php if ($application['address']): ?>
        <div class="mt-3 small"><span class="text-muted-2 d-block">Address</span><?= nl2br(e((string) $application['address'])) ?></div>
      <?php endif; ?>
      <?php if ($application['motivation']): ?>
        <div class="mt-3"><h3 class="h6">Statement of purpose</h3><p class="small mb-0"><?= nl2br(e((string) $application['motivation'])) ?></p></div>
      <?php endif; ?>
      <div class="divider"></div>
      <h3 class="h6">Documents</h3>
      <div class="d-flex flex-wrap gap-2">
        <?php foreach (['photo' => 'Photograph', 'id_proof' => 'ID proof', 'signature' => 'Signature'] as $field => $label): ?>
          <?php if ($application[$field . '_path']): ?>
            <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/applications/' . $application['id'] . '/file/' . $field) ?>" target="_blank" rel="noopener"><i class="fa-regular fa-file me-1"></i><?= $label ?></a>
          <?php else: ?>
            <span class="chip"><?= $label ?>: not provided</span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="panel mt-4">
      <div class="panel-head"><h2>Decision history</h2></div>
      <?php if (!$history): ?><p class="small text-muted-2 mb-0">No recorded actions yet.</p><?php else: ?>
        <ul class="timeline">
          <?php foreach ($history as $entry): ?>
            <li>
              <strong><?= e(humanise($entry['action'])) ?></strong>
              <span><?= e($entry['user_name'] ?? 'System') ?> · <?= e(fmt_datetime($entry['created_at'])) ?><?= $entry['details'] ? ' — ' . e($entry['details']) : '' ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="panel">
      <div class="panel-head"><h2>Review decision</h2></div>
      <?php if ($application['status'] === 'approved'): ?>
        <div class="alert alert-success mb-3">Approved<?= $membership ? ' — membership <strong class="mono">' . e($membership['membership_no']) . '</strong>' : '' ?>.</div>
      <?php endif; ?>
      <form method="post" action="<?= url('admin/applications/' . $application['id'] . '/status') ?>" data-once data-confirm="Save this decision? Status changes are e-mailed to the applicant.">
        <?= csrf_field() ?>
        <label class="form-label" for="status">New status</label>
        <select class="form-select mb-3" id="status" name="status" required>
          <?php foreach ($statuses as $option): ?>
            <option value="<?= $option ?>" <?= $application['status'] === $option ? 'selected' : '' ?>><?= e(humanise($option)) ?></option>
          <?php endforeach; ?>
        </select>
        <label class="form-label" for="review_notes">Review notes <span class="text-muted-2">(required for rejection; shared with applicant)</span></label>
        <textarea class="form-control mb-3" id="review_notes" name="review_notes" rows="4"><?= e((string) $application['review_notes']) ?></textarea>
        <div class="note mb-3">Approving generates the sequential membership number, creates the member account if needed and e-mails a one-time activation link. No password is generated or sent.</div>
        <button class="btn btn-brand w-100" type="submit">Save decision</button>
      </form>
    </div>

    <?php if ($membership): ?>
      <div class="panel mt-4">
        <h2 class="h6">Issued membership</h2>
        <ul class="list-unstyled small mb-2">
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Number</span><strong class="mono"><?= e($membership['membership_no']) ?></strong></li>
          <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Valid from</span><strong><?= e(fmt_date($membership['valid_from'])) ?></strong></li>
          <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Valid until</span><strong><?= e(fmt_date($membership['valid_until'])) ?></strong></li>
        </ul>
        <a class="btn btn-sm btn-outline-navy w-100" href="<?= url('admin/primary-members/' . $membership['id'] . '/card') ?>" target="_blank" rel="noopener">Download membership card</a>
      </div>
    <?php endif; ?>
  </div>
</div>
