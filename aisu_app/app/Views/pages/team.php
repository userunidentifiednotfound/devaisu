<?php /** @var array $members, $levels, $counts; @var string $level */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Leadership</span>
    <h1>Our Team</h1>
    <p>Office bearers at every level, with defined terms and recorded responsibilities. Only current, active members are listed.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><span>Our Team</span></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="d-flex flex-wrap gap-2 mb-4">
      <a class="chip <?= $level === '' ? 'active' : '' ?>" href="<?= url('team') ?>">All levels</a>
      <?php foreach ($levels as $item): ?>
        <a class="chip <?= $level === $item ? 'active' : '' ?>" href="<?= url('team?level=' . $item) ?>">
          <?= e(humanise($item)) ?><?php if (!empty($counts[$item])): ?> <span class="text-muted-2">(<?= (int) $counts[$item] ?>)</span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (!$members): ?>
      <div class="panel empty-state"><i class="fa-solid fa-users"></i>No team members are listed for this level yet.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($members as $member): ?>
          <div class="col-sm-6 col-lg-3">
            <div class="team-card">
              <div class="team-card__photo">
                <?php if ($member['photo_path']): ?>
                  <img src="<?= upload_url($member['photo_path']) ?>" alt="<?= attr($member['name']) ?>" loading="lazy">
                <?php else: ?>
                  <span class="initials"><?= e(mb_substr($member['name'], 0, 1)) ?></span>
                <?php endif; ?>
              </div>
              <div class="team-card__body">
                <h3><?= e($member['name']) ?></h3>
                <span><?= e($member['designation']) ?></span>
                <small><?= e(humanise($member['level'])) ?><?= $member['state_name'] ? ' · ' . e($member['state_name']) : '' ?></small>
                <?php if ($member['bio']): ?>
                  <p class="small text-muted-2 mt-2 mb-0"><?= e(mb_strimwidth((string) $member['bio'], 0, 110, '…')) ?></p>
                <?php endif; ?>
                <?php if ($member['email']): ?>
                  <a class="small d-inline-block mt-2" href="mailto:<?= attr($member['email']) ?>"><i class="fa-regular fa-envelope me-1"></i>Contact</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section bg-soft">
  <div class="container text-center">
    <h2 class="mb-2">Want to serve?</h2>
    <p class="mx-auto" style="max-width:560px">Membership is the first step. Leadership roles are assigned through recorded appointments and internal elections, not purchased.</p>
    <a class="btn btn-brand" href="<?= url('join') ?>">Join AISU</a>
  </div>
</section>
