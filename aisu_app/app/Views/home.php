<?php /** @var array $stats, $featured, $events, $competitions, $team, $testimonials, $photos, $winners */ ?>
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <span class="eyebrow"><?= e(content('hero_eyebrow', 'Students First. Nation Always.')) ?></span>
        <h1><?= e(content('hero_title', 'One union. Every campus. A stronger India.')) ?></h1>
        <p class="mt-3"><?= e(content('hero_text', 'AISU4India brings students from every state, district and institution into one accountable national organisation — with real programmes, real representation and real support.')) ?></p>
        <div class="hero-actions">
          <a class="btn btn-brand btn-lg" href="<?= url('join') ?>">Become a member <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
          <a class="btn btn-outline-light btn-lg" href="<?= url('complaints') ?>">File a complaint</a>
        </div>
        <div class="d-flex flex-wrap gap-4 mt-4 pt-2 text-white-70" style="font-size:.8rem">
          <span><i class="fa-solid fa-check text-orange me-1"></i> 3-year membership validity</span>
          <span><i class="fa-solid fa-check text-orange me-1"></i> Verified digital certificates</span>
          <span><i class="fa-solid fa-check text-orange me-1"></i> Confidential grievance redressal</span>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="hero-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
              <div class="section-label mb-1">Live membership</div>
              <h3 class="mb-0">The union at a glance</h3>
            </div>
            <span class="badge badge-success">Verified data</span>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-6"><div class="stat-tile"><span>Primary members</span><strong><?= number_format($stats['primary_members']) ?></strong><small>active</small></div></div>
            <div class="col-6"><div class="stat-tile"><span>Student members</span><strong><?= number_format($stats['student_members']) ?></strong><small>active</small></div></div>
          </div>
          <ul>
            <li><i class="fa-solid fa-building-columns"></i><span><strong><?= number_format($stats['institutions']) ?></strong> institutions connected across <strong><?= number_format($stats['states']) ?></strong> states and UTs</span></li>
            <li><i class="fa-solid fa-trophy"></i><span><strong><?= number_format($stats['competitions']) ?></strong> competitions and <strong><?= number_format($stats['certificates']) ?></strong> certificates issued</span></li>
          </ul>
          <a class="btn btn-outline-navy w-100 mt-3" href="<?= url('verify') ?>"><i class="fa-solid fa-certificate me-2"></i>Verify a certificate</a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row align-items-end mb-4">
      <div class="col-lg-7">
        <div class="section-label">What we do</div>
        <h2 class="mb-2">A union built for real student outcomes</h2>
        <p class="mb-0">Every programme is documented, every application is tracked, and every certificate can be verified independently.</p>
      </div>
      <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
        <a class="btn btn-outline-brand" href="<?= url('initiatives') ?>">Explore initiatives <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
      </div>
    </div>
    <div class="row g-4">
      <?php
      $features = [
          ['fa-id-card', 'Membership', 'Primary and student membership with a permanent AISU number, digital card and public verification.', 'join'],
          ['fa-trophy', 'Competitions', 'National essay, quiz, debate and innovation contests with transparent evaluation and results.', 'competitions'],
          ['fa-briefcase', 'Internships', 'Structured internships with departments, mentors and documented weekly progress.', 'internships'],
          ['fa-lightbulb', 'Innovation Cell', 'A route from idea to pilot for student innovations, with review and incubation support.', 'join/innovation'],
          ['fa-scale-balanced', 'Grievance redressal', 'A confidential complaints desk with reference numbers, tracked actions and resolution notes.', 'complaints'],
          ['fa-building-columns', 'Institutional affiliation', 'Formal affiliation for colleges and universities that meet our standards.', 'join/affiliation'],
      ];
      foreach ($features as [$icon, $title, $text, $link]): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card-aisu">
            <span class="icon-tile"><i class="fa-solid <?= $icon ?>"></i></span>
            <h3><?= e($title) ?></h3>
            <p><?= e($text) ?></p>
            <a class="d-inline-block mt-3 small fw-medium" href="<?= url($link) ?>">Learn more <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($competitions): ?>
<section class="section bg-soft">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <div class="section-label">Open now</div>
        <h2 class="mb-0">Competitions & calls for entry</h2>
      </div>
      <a class="btn btn-outline-navy btn-sm" href="<?= url('competitions') ?>">All competitions</a>
    </div>
    <div class="row g-4">
      <?php foreach ($competitions as $competition): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card-aisu d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge badge-navy"><?= e($competition['category'] ?: 'Competition') ?></span>
              <span class="small text-muted-2"><?= e(ucfirst($competition['mode'])) ?></span>
            </div>
            <h3><?= e($competition['title']) ?></h3>
            <p><?= e(mb_strimwidth(strip_tags((string) $competition['description']), 0, 130, '…')) ?></p>
            <div class="mt-auto pt-3 d-flex justify-content-between align-items-center">
              <small class="text-muted-2"><i class="fa-regular fa-calendar me-1"></i><?= e(fmt_date($competition['start_date'])) ?></small>
              <a class="btn btn-sm btn-outline-brand" href="<?= url('competitions/' . $competition['slug']) ?>">Details</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($winners)): ?>
<section class="section bg-soft">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <div class="section-label">Hall of fame</div>
        <h2 class="mb-0">Recent winners</h2>
      </div>
      <a class="btn btn-outline-navy btn-sm" href="<?= url('results') ?>">All results</a>
    </div>
    <div class="row g-3">
      <?php foreach ($winners as $winner): ?>
        <?php
          $pos = (int) $winner['position'];
          $medal = $pos === 1 ? 'badge-success' : ($pos === 2 ? 'badge-info' : 'badge-warning');
        ?>
        <div class="col-md-6 col-lg-4">
          <div class="card-aisu d-flex align-items-center gap-3">
            <span class="badge <?= $medal ?>" style="font-size:1rem;padding:.5rem .7rem"><?= e(ordinal($pos)) ?></span>
            <div>
              <h3 style="font-size:.95rem;margin-bottom:.15rem"><?= e($winner['participant_name'] ?? '—') ?></h3>
              <small class="text-muted-2 d-block"><?= e($winner['competition_title']) ?></small>
              <?php if (!empty($winner['award'])): ?><small class="text-orange"><?= e($winner['award']) ?></small><?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-end mb-4">
          <div>
            <div class="section-label">Latest</div>
            <h2 class="mb-0">News & announcements</h2>
          </div>
          <a class="small fw-medium" href="<?= url('news') ?>">All news <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
        </div>
        <div class="row g-4">
          <?php foreach ($featured as $article): ?>
            <div class="col-md-6">
              <article class="card-news">
                <a class="card-news__media" href="<?= url('news/' . $article['slug']) ?>">
                  <img src="<?= upload_url($article['image_path']) ?>" alt="" loading="lazy">
                </a>
                <div class="card-news__body">
                  <span class="card-news__meta"><?= e(humanise($article['type'])) ?> · <?= e(fmt_date($article['published_at'])) ?></span>
                  <h3><a href="<?= url('news/' . $article['slug']) ?>"><?= e($article['title']) ?></a></h3>
                  <p><?= e(mb_strimwidth((string) ($article['excerpt'] ?: strip_tags((string) $article['body'])), 0, 120, '…')) ?></p>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
          <?php if (!$featured): ?>
            <div class="col-12"><div class="panel empty-state"><i class="fa-regular fa-newspaper"></i>Published announcements will appear here.</div></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="section-label">Calendar</div>
        <h2 class="mb-4">Upcoming events</h2>
        <div class="d-grid gap-3">
          <?php foreach ($events as $event): ?>
            <div class="card-aisu">
              <div class="d-flex gap-3">
                <div class="text-center" style="min-width:56px">
                  <div class="fw-bold" style="font-size:1.3rem;color:var(--aisu-burnt)"><?= e(fmt_date($event['start_at'], 'd')) ?></div>
                  <div class="small text-uppercase text-muted-2"><?= e(fmt_date($event['start_at'], 'M')) ?></div>
                </div>
                <div>
                  <h3 style="font-size:.95rem"><?= e($event['title']) ?></h3>
                  <p class="small mb-1"><i class="fa-solid fa-location-dot me-1"></i><?= e($event['venue'] ?: humanise($event['mode'])) ?></p>
                  <small class="text-muted-2"><?= e(fmt_datetime($event['start_at'])) ?></small>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (!$events): ?>
            <div class="panel empty-state"><i class="fa-regular fa-calendar"></i>No upcoming events are scheduled.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($photos): ?>
<section class="section bg-soft">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div><div class="section-label">From the field</div><h2 class="mb-0">Gallery</h2></div>
      <a class="small fw-medium" href="<?= url('gallery') ?>">View gallery <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
    </div>
    <div class="gallery-grid">
      <?php foreach (array_slice($photos, 0, 6) as $photo): ?>
        <a class="gallery-item" href="<?= upload_url($photo['image_path']) ?>" target="_blank" rel="noopener">
          <img src="<?= upload_url($photo['image_path']) ?>" alt="<?= attr($photo['caption'] ?: 'AISU event photograph') ?>" loading="lazy">
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <div class="section-label">Leadership</div>
        <h2>Meet the national team</h2>
        <p>Our office bearers are elected and accountable. Every role, term and responsibility is recorded in the member role history.</p>
        <a class="btn btn-outline-brand" href="<?= url('team') ?>">See the full team</a>
      </div>
      <div class="col-lg-7">
        <div class="row g-3">
          <?php foreach ($team as $member): ?>
            <div class="col-6 col-md-3">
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
                </div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (!$team): ?>
            <div class="col-12"><div class="panel empty-state">National office bearers will be listed here.</div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($testimonials): ?>
<section class="section bg-soft">
  <div class="container">
    <div class="section-head center"><div class="section-label">Student voices</div><h2>What members say</h2></div>
    <div class="row g-4">
      <?php foreach ($testimonials as $testimonial): ?>
        <div class="col-md-4">
          <div class="card-aisu">
            <i class="fa-solid fa-quote-left text-orange mb-3"></i>
            <p class="serif" style="color:var(--aisu-navy);font-size:.98rem">“<?= e($testimonial['quote']) ?>”</p>
            <div class="d-flex align-items-center gap-2 mt-3">
              <span class="avatar"><?= e(mb_substr($testimonial['name'], 0, 1)) ?></span>
              <div><strong class="d-block" style="font-size:.86rem"><?= e($testimonial['name']) ?></strong><small class="text-muted-2"><?= e($testimonial['role']) ?></small></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="p-4 p-lg-5 rounded-4" style="background:linear-gradient(120deg,#202D4C,#2C3B5F);color:#fff;position:relative;overflow:hidden">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <span class="eyebrow">Take the next step</span>
          <h2 style="color:#fff" class="mb-2">Your membership is a commitment to students.</h2>
          <p style="color:rgba(255,255,255,.72)" class="mb-0">Apply online in minutes. Every application is reviewed by a named office bearer, and every approval issues a verifiable membership number.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a class="btn btn-brand btn-lg" href="<?= url('join/primary') ?>">Apply for membership</a>
        </div>
      </div>
    </div>
  </div>
</section>
