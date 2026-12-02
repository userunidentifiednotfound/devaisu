<?php
/** @var string $content */
$user = auth();
$current = basename(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$links = [
    ['dashboard', 'Overview', 'fa-gauge-high'],
    ['dashboard/profile', 'Profile', 'fa-user'],
    ['dashboard/membership', 'Membership', 'fa-id-card'],
    ['dashboard/applications', 'Applications', 'fa-file-lines'],
    ['dashboard/certificates', 'Certificates', 'fa-certificate'],
    ['dashboard/quiz', 'Quiz history', 'fa-circle-question'],
    ['dashboard/complaints', 'Complaints', 'fa-shield-halved'],
    ['dashboard/notifications', 'Notifications', 'fa-bell'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Dashboard') . ' — ' . setting('site.name', 'AISU4India')) ?></title>
<meta name="csrf-token" content="<?= attr(csrf_token()) ?>">
<meta name="robots" content="noindex">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="dash-shell">
<div class="dash-sidebar">
  <a class="brand" href="<?= url('dashboard') ?>"><img src="<?= brand_logo() ?>" alt="" width="34" height="34"><span>AISU<span>4</span>India</span></a>
  <nav>
    <div class="side-label">Member area</div>
    <?php foreach ($links as [$href, $label, $icon]): ?>
      <a href="<?= url($href) ?>" class="<?= ($_SERVER['REQUEST_URI'] ?? '') === parse_url(url($href), PHP_URL_PATH) ? 'active' : '' ?>"><i class="fa-solid <?= $icon ?>"></i><?= e($label) ?></a>
    <?php endforeach; ?>
    <div class="side-label">Public site</div>
    <a href="<?= url('/') ?>"><i class="fa-solid fa-globe"></i>Main website</a>
    <a href="<?= url('quiz') ?>"><i class="fa-solid fa-stopwatch"></i>Join a quiz</a>
    <?php if (in_array($user['user_type'] ?? '', ['admin', 'department'], true)): ?>
      <a href="<?= url('admin') ?>"><i class="fa-solid fa-shield-halved"></i>Admin portal</a>
    <?php endif; ?>
  </nav>
  <form method="post" action="<?= url('logout') ?>" class="mt-4 px-2">
    <?= csrf_field() ?>
    <button class="btn btn-sm btn-outline-light w-100" type="submit"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Sign out</button>
  </form>
</div>
<div class="dash-main">
  <div class="dash-topbar">
    <div>
      <h1><?= e($title ?? 'Dashboard') ?></h1>
      <div class="small text-muted-2">Signed in as <?= e($user['name'] ?? '') ?><?= !empty($user['member_code']) ? ' · ' . e($user['member_code']) : '' ?></div>
    </div>
    <a class="btn btn-sm btn-outline-navy" href="<?= url('dashboard/notifications') ?>"><i class="fa-regular fa-bell me-1"></i> Notifications</a>
  </div>
  <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
  <?= $content ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
