<?php
/** @var string $content */
$siteName = setting('site.name', 'All India Students Union');
$pageTitle = isset($title) ? $title . ' — ' . $siteName : $siteName;
$user = auth();
$nav = [
    ['label' => 'Home', 'url' => '', 'match' => ''],
    ['label' => 'About', 'url' => 'about', 'match' => 'about'],
    ['label' => 'Our Team', 'url' => 'team', 'match' => 'team'],
    ['label' => 'Competitions', 'url' => 'competitions', 'match' => 'competitions'],
    ['label' => 'Initiatives', 'url' => 'initiatives', 'match' => 'initiatives'],
    ['label' => 'News', 'url' => 'news', 'match' => 'news'],
    ['label' => 'Gallery', 'url' => 'gallery', 'match' => 'gallery'],
    ['label' => 'Contact', 'url' => 'contact', 'match' => 'contact'],
];
$current = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
$current = preg_replace('#^index\.php/?#', '', $current) ?? '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= attr($metaDescription ?? 'All India Students Union — membership, competitions, internships, innovation and student grievance redressal across India.') ?>">
<meta name="theme-color" content="#202D4C">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Merriweather:ital,wght@0,400;0,700;1,400&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="<?= attr($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="topbar__contact">
      <a href="mailto:<?= attr(setting('site.email', 'info@aisu4india.org')) ?>"><i class="fa-regular fa-envelope"></i> <?= e(setting('site.email', 'info@aisu4india.org')) ?></a>
      <a href="tel:<?= attr(preg_replace('/\s+/', '', (string) setting('site.phone', ''))) ?>"><i class="fa-solid fa-phone"></i> <?= e(setting('site.phone', '')) ?></a>
    </div>
    <div class="topbar__meta">
      <a href="<?= url('verify') ?>"><i class="fa-solid fa-certificate"></i> Verify a certificate</a>
      <?php if ($user): ?>
        <a href="<?= url(in_array($user['user_type'], ['admin', 'department'], true) ? 'admin' : 'dashboard') ?>"><i class="fa-regular fa-user"></i> <?= e($user['name']) ?></a>
      <?php else: ?>
        <a href="<?= url('login') ?>"><i class="fa-regular fa-user"></i> Sign in</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<header class="site-header">
  <div class="container">
    <nav class="navbar navbar-expand-lg p-0">
      <a class="navbar-brand" href="<?= url('/') ?>">
        <img src="<?= brand_logo() ?>" alt="" width="46" height="46">
        <span class="brand-text">
          <strong>AISU<span>4</span>India</strong>
          <small>All India Students Union</small>
        </span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto align-items-lg-center">
          <?php foreach ($nav as $item): ?>
            <li class="nav-item">
              <a class="nav-link <?= $current === $item['match'] ? 'active' : '' ?>" href="<?= url($item['url']) ?>"><?= e($item['label']) ?></a>
            </li>
          <?php endforeach; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">More</a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= url('results') ?>">Results</a></li>
              <li><a class="dropdown-item" href="<?= url('quiz') ?>">Quiz portal</a></li>
              <li><a class="dropdown-item" href="<?= url('internships') ?>">Internships</a></li>
              <li><a class="dropdown-item" href="<?= url('complaints') ?>">File a complaint</a></li>
              <li><a class="dropdown-item" href="<?= url('petitions') ?>">Petitions</a></li>
              <li><a class="dropdown-item" href="<?= url('events') ?>">Events</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= url('admin') ?>">Admin portal</a></li>
            </ul>
          </li>
          <li class="nav-item ms-lg-3">
            <a class="btn btn-brand" href="<?= url('join') ?>">Join AISU <i class="fa-solid fa-arrow-right-long"></i></a>
          </li>
        </ul>
      </div>
    </nav>
  </div>
</header>

<?php if ($msg = flash('success')): ?>
  <div class="container mt-3"><div class="alert alert-success alert-dismissible fade show" role="status">
    <i class="fa-solid fa-circle-check me-2"></i><?= e($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
  <div class="container mt-3"><div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fa-solid fa-circle-exclamation me-2"></i><?= e($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div></div>
<?php endif; ?>

<main id="main">
<?= $content ?>
</main>

<section class="newsletter">
  <div class="container">
    <div class="newsletter__inner">
      <div>
        <h2>Stay informed</h2>
        <p>Announcements, competition deadlines and results — straight to your inbox.</p>
      </div>
      <form method="post" action="<?= url('newsletter') ?>" class="newsletter__form">
        <?= csrf_field() ?>
        <label class="visually-hidden" for="newsletter-email">E-mail address</label>
        <input id="newsletter-email" type="email" name="email" class="form-control" placeholder="you@example.com" required>
        <button class="btn btn-brand" type="submit">Subscribe</button>
      </form>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <a class="footer-brand" href="<?= url('/') ?>">
          <img src="<?= brand_logo() ?>" alt="" width="42" height="42">
          <span>AISU<span>4</span>India</span>
        </a>
        <p class="mt-3"><?= e(content('about_intro', 'A national student organisation built on transparency, merit and service.')) ?></p>
        <div class="footer-social">
          <?php foreach (['facebook' => 'facebook-f', 'instagram' => 'instagram', 'twitter' => 'x-twitter', 'youtube' => 'youtube'] as $key => $icon): ?>
            <?php if (setting('site.' . $key)): ?>
              <a href="<?= attr(setting('site.' . $key)) ?>" aria-label="<?= e(ucfirst($key)) ?>" rel="noopener"><i class="fa-brands fa-<?= $icon ?>"></i></a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h3>Organisation</h3>
        <ul class="footer-links">
          <li><a href="<?= url('about') ?>">About us</a></li>
          <li><a href="<?= url('team') ?>">Our team</a></li>
          <li><a href="<?= url('initiatives') ?>">Initiatives</a></li>
          <li><a href="<?= url('news') ?>">News</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h3>Students</h3>
        <ul class="footer-links">
          <li><a href="<?= url('join') ?>">Membership</a></li>
          <li><a href="<?= url('competitions') ?>">Competitions</a></li>
          <li><a href="<?= url('internships') ?>">Internships</a></li>
          <li><a href="<?= url('quiz') ?>">Quiz portal</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h3>National office</h3>
        <ul class="footer-contact">
          <li><i class="fa-solid fa-location-dot"></i> <?= e(setting('site.address', 'New Delhi, India')) ?></li>
          <li><i class="fa-regular fa-envelope"></i> <a href="mailto:<?= attr(setting('site.email', '')) ?>"><?= e(setting('site.email', '')) ?></a></li>
          <li><i class="fa-solid fa-phone"></i> <?= e(setting('site.phone', '')) ?></li>
        </ul>
        <a class="btn btn-outline-light btn-sm mt-2" href="<?= url('complaints') ?>">Confidential complaint</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</span>
      <span><a href="<?= url('verify') ?>">Certificate verification</a> · <a href="<?= url('admin') ?>">Admin</a></span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
