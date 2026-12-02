<?php /** @var array $stats, $objectives */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">About the union</span>
    <h1>A national student organisation, accountable by design.</h1>
    <p><?= e(content('about_intro', 'The All India Students Union is a national student organisation built on transparency, merit and service.')) ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>About</span></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-start">
      <div class="col-lg-7">
        <div class="section-label">Who we are</div>
        <h2 class="mb-3">Structure that reaches every campus</h2>
        <p>We organise through six accountable levels — national, state, district, mandal, institutional and department. Each level has defined responsibilities, and every office bearer's term is recorded in the member role history so that leadership remains traceable.</p>
        <p>Membership is open to students and to those who share our standards. Primary members hold a permanent AISU number valid for three years; student members receive a campus-level membership with the same verification guarantees.</p>
        <div class="row g-3 mt-4">
          <?php foreach ($objectives as $objective): ?>
            <div class="col-md-6">
              <div class="card-aisu">
                <span class="icon-tile"><i class="fa-solid <?= e($objective['icon']) ?>"></i></span>
                <h3><?= e($objective['title']) ?></h3>
                <p><?= e($objective['text']) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="form-card">
          <div class="section-label">Our record</div>
          <h3 class="mb-3">Measured, not claimed</h3>
          <div class="row g-3">
            <div class="col-6"><div class="stat-tile"><span>Primary members</span><strong><?= number_format($stats['members']) ?></strong><small>active</small></div></div>
            <div class="col-6"><div class="stat-tile"><span>Student members</span><strong><?= number_format($stats['students']) ?></strong><small>active</small></div></div>
            <div class="col-6"><div class="stat-tile"><span>Institutions</span><strong><?= number_format($stats['institutions']) ?></strong><small>connected</small></div></div>
            <div class="col-6"><div class="stat-tile"><span>States & UTs</span><strong><?= number_format($stats['states']) ?></strong><small>covered</small></div></div>
          </div>
          <p class="small text-muted-2 mt-3 mb-0">These figures are read live from the membership database; they are never hard-coded.</p>
        </div>
        <div class="form-card mt-4" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <div class="section-label">Mission</div>
          <p class="mb-3" style="color:var(--aisu-navy)"><?= e(content('mission', 'To protect student rights, widen access to opportunity, and hold institutions accountable through lawful, documented and constructive engagement.')) ?></p>
          <div class="section-label">Vision</div>
          <p class="mb-0" style="color:var(--aisu-navy)"><?= e(content('vision', 'A generation of students who lead with integrity, compete on merit, and build institutions that serve the country.')) ?></p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section bg-soft">
  <div class="container">
    <div class="section-head center">
      <div class="section-label">How we work</div>
      <h2>Documented at every step</h2>
      <p>Membership, competitions and complaints follow a fixed workflow with audit trails — not informal assurances.</p>
    </div>
    <div class="row g-4">
      <?php
      $steps = [
          ['01', 'Apply online', 'Submit your details and documents through a validated form. You receive an application number immediately.'],
          ['02', 'Named review', 'An office bearer reviews the application. Additional information can be requested, with reasons recorded.'],
          ['03', 'Approval & ID', 'On approval, a sequential membership number is issued and a one-time activation link is e-mailed.'],
          ['04', 'Verify any time', 'Membership numbers and certificates can be verified independently on this website.'],
      ];
      foreach ($steps as [$number, $title, $text]): ?>
        <div class="col-md-6 col-lg-3">
          <div class="card-aisu h-100">
            <div class="fw-bold mb-2" style="font-size:1.6rem;color:var(--aisu-orange)"><?= e($number) ?></div>
            <h3><?= e($title) ?></h3>
            <p><?= e($text) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-lg-7">
        <h2>Questions about membership or affiliation?</h2>
        <p class="mb-0">The national office responds to enquiries within three working days. For urgent student welfare issues, use the confidential complaints desk.</p>
      </div>
      <div class="col-lg-5 text-lg-end">
        <a class="btn btn-brand" href="<?= url('contact') ?>">Contact the office</a>
        <a class="btn btn-outline-navy" href="<?= url('complaints') ?>">File a complaint</a>
      </div>
    </div>
  </div>
</section>
