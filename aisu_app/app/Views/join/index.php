<?php /** @var array $counts */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Membership</span>
    <h1>Join AISU4India</h1>
    <p>Choose the membership that fits you. Every application follows a documented review and issues a permanent, verifiable number.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Join</span></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="card-aisu h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start">
            <span class="icon-tile"><i class="fa-solid fa-id-card"></i></span>
            <span class="badge badge-navy">3-year validity</span>
          </div>
          <h2 style="font-size:1.35rem">Primary Membership</h2>
          <p>For students and young leaders who want full membership of the union: voting participation, committee eligibility and a permanent AISU number.</p>
          <ul class="small text-muted-2">
            <li>Membership number format <span class="mono">AISU + state + year + serial</span></li>
            <li>Digital membership card</li>
            <li>Eligible for state, district and institutional roles</li>
            <li>Renewable every three years</li>
          </ul>
          <div class="mt-auto d-flex justify-content-between align-items-center pt-3">
            <div><span class="text-muted-2 small">Fee</span><div class="fw-bold" style="font-size:1.2rem"><?= e(money(setting('membership.primary_fee', 100))) ?></div></div>
            <a class="btn btn-brand" href="<?= url('join/primary') ?>">Apply <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card-aisu h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start">
            <span class="icon-tile"><i class="fa-solid fa-graduation-cap"></i></span>
            <span class="badge badge-navy">Campus level</span>
          </div>
          <h2 style="font-size:1.35rem">Student Membership</h2>
          <p>For current students who want campus-level representation, competition access and the student support desk.</p>
          <ul class="small text-muted-2">
            <li>Membership number format <span class="mono">AISUSM + state + year + 6 digits</span></li>
            <li>Campus coordinator support</li>
            <li>Access to competitions and internships</li>
            <li>Annual validity</li>
          </ul>
          <div class="mt-auto d-flex justify-content-between align-items-center pt-3">
            <div><span class="text-muted-2 small">Fee</span><div class="fw-bold" style="font-size:1.2rem"><?= e(money(setting('membership.student_fee', 50))) ?></div></div>
            <a class="btn btn-brand" href="<?= url('join/student') ?>">Apply <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card-aisu h-100 d-flex flex-column">
          <span class="icon-tile"><i class="fa-solid fa-building-columns"></i></span>
          <h2 style="font-size:1.35rem">Institutional Affiliation</h2>
          <p>For colleges, universities and institutes seeking formal affiliation with the union and priority access to national programmes.</p>
          <ul class="small text-muted-2">
            <li>Affiliation number format <span class="mono">FIYAOA + year + serial</span></li>
            <li>Named nodal officer</li>
            <li>Documented institutional review</li>
          </ul>
          <div class="mt-auto pt-3"><a class="btn btn-outline-brand" href="<?= url('join/affiliation') ?>">Request affiliation</a></div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card-aisu h-100 d-flex flex-column">
          <span class="icon-tile"><i class="fa-solid fa-lightbulb"></i></span>
          <h2 style="font-size:1.35rem">Innovation Cell</h2>
          <p>Submit an innovation proposal for review by the AISU Innovation Cell. Proposals receive structured feedback and pilot support where viable.</p>
          <ul class="small text-muted-2">
            <li>Proposal number format <span class="mono">AISUIC + year + serial</span></li>
            <li>Reviewer scoring and written recommendations</li>
            <li>Account required to submit and track</li>
          </ul>
          <div class="mt-auto pt-3"><a class="btn btn-outline-brand" href="<?= url('join/innovation') ?>">Submit a proposal</a></div>
        </div>
      </div>
    </div>

    <div class="note mt-4"><?= e(content('join_note', 'Membership fees are collected at the state office or through the official payment link shared after approval. No payment is collected on this website.')) ?></div>

    <div class="row g-3 mt-4">
      <div class="col-6 col-lg-3"><div class="stat-tile"><span>Primary members</span><strong><?= number_format($counts['primary']) ?></strong></div></div>
      <div class="col-6 col-lg-3"><div class="stat-tile"><span>Student members</span><strong><?= number_format($counts['student']) ?></strong></div></div>
      <div class="col-6 col-lg-3"><div class="stat-tile"><span>Affiliated institutions</span><strong><?= number_format($counts['affiliated']) ?></strong></div></div>
      <div class="col-6 col-lg-3"><div class="stat-tile"><span>Innovation proposals</span><strong><?= number_format($counts['innovation']) ?></strong></div></div>
    </div>
  </div>
</section>
