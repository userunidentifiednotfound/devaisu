<?php /** @var array $internships */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Programmes</span>
    <h1>Initiatives</h1>
    <p><?= e(content('initiatives_intro', 'Our programmes connect students to practical experience, mentorship and national recognition.')) ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Initiatives</span></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="card-aisu h-100">
          <span class="icon-tile"><i class="fa-solid fa-briefcase"></i></span>
          <h2 style="font-size:1.35rem">Internship Programme</h2>
          <p>Structured placements across research, communications, legal aid, technology and student welfare. Interns report weekly, receive mentor feedback and finish with a verified completion certificate.</p>
          <ul class="small text-muted-2 mt-3">
            <li>Remote, onsite and hybrid placements</li>
            <li>Documented weekly progress reports</li>
            <li>Certificate with an independently verifiable number</li>
          </ul>
          <a class="btn btn-outline-brand btn-sm mt-2" href="<?= url('internships') ?>">View internships</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card-aisu h-100">
          <span class="icon-tile"><i class="fa-solid fa-lightbulb"></i></span>
          <h2 style="font-size:1.35rem">Innovation Cell</h2>
          <p>A review pathway for student ideas that solve real problems. Proposals are scored by reviewers, and promising ideas receive mentorship, pilot support and introduction to institutional partners.</p>
          <ul class="small text-muted-2 mt-3">
            <li>Idea, prototype and pilot stages</li>
            <li>Written reviewer feedback on every proposal</li>
            <li>Sequential AISUIC proposal numbers</li>
          </ul>
          <a class="btn btn-outline-brand btn-sm mt-2" href="<?= url('join/innovation') ?>">Submit a proposal</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card-aisu h-100">
          <span class="icon-tile"><i class="fa-solid fa-building-columns"></i></span>
          <h2 style="font-size:1.35rem">Institutional Affiliation</h2>
          <p>Colleges, universities and institutes can affiliate formally. Affiliated institutions receive a FIYAOA affiliation number, a nodal officer listing and priority access to national programmes.</p>
          <ul class="small text-muted-2 mt-3">
            <li>Documented review of institutional credentials</li>
            <li>Named nodal officer and escalation path</li>
            <li>Annual renewal with recorded status</li>
          </ul>
          <a class="btn btn-outline-brand btn-sm mt-2" href="<?= url('join/affiliation') ?>">Apply for affiliation</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card-aisu h-100">
          <span class="icon-tile"><i class="fa-solid fa-scale-balanced"></i></span>
          <h2 style="font-size:1.35rem">Student Welfare & Grievance Desk</h2>
          <p>A confidential channel for academic, fee, facility, harassment and discrimination complaints. Every case receives a reference number and a recorded action history.</p>
          <ul class="small text-muted-2 mt-3">
            <li>Anonymous complaints accepted</li>
            <li>Priority triage for safety-related cases</li>
            <li>Resolution notes shared with the complainant</li>
          </ul>
          <a class="btn btn-outline-brand btn-sm mt-2" href="<?= url('complaints') ?>">File a complaint</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($internships): ?>
<section class="section bg-soft">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div><div class="section-label">Currently open</div><h2 class="mb-0">Internship openings</h2></div>
      <a class="btn btn-outline-navy btn-sm" href="<?= url('internships') ?>">All openings</a>
    </div>
    <div class="row g-4">
      <?php foreach ($internships as $internship): ?>
        <div class="col-md-6">
          <div class="card-aisu">
            <div class="d-flex justify-content-between"><span class="badge badge-navy"><?= e($internship['department'] ?: 'General') ?></span><small class="text-muted-2"><?= e(ucfirst($internship['mode'])) ?></small></div>
            <h3 class="mt-2"><?= e($internship['title']) ?></h3>
            <p class="small mb-2"><?= e(mb_strimwidth(strip_tags((string) $internship['description']), 0, 120, '…')) ?></p>
            <div class="d-flex justify-content-between align-items-center">
              <small class="text-muted-2"><i class="fa-regular fa-clock me-1"></i><?= e($internship['duration'] ?: 'Flexible') ?></small>
              <a class="btn btn-sm btn-outline-brand" href="<?= url('internships/' . $internship['slug']) ?>">Apply</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
