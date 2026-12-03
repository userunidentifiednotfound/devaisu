<?php
/** @var string $content */
$user = auth();
$definitions = require APP_BASE . '/config/resources.php';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '';
$basePath = rtrim(parse_url(base_url(), PHP_URL_PATH) ?: '', '/');
if ($basePath !== '' && str_starts_with($currentPath, $basePath)) {
    $currentPath = substr($currentPath, strlen($basePath));
}
$currentPath = '/' . trim($currentPath, '/');

$groups = [
    'Overview' => [
        ['admin', 'Dashboard', 'fa-gauge-high', 'dashboard.view', null],
    ],
    'Membership' => [
        ['admin/applications', 'Applications', 'fa-file-signature', 'applications.view', null],
        ['admin/primary-members', 'Primary Members', 'fa-id-card', 'members.view', null],
        ['admin/student-members', 'Student Members', 'fa-graduation-cap', 'students.view', null],
        ['admin/affiliations', 'Affiliations', 'fa-building-columns', 'affiliations.view', null],
        ['admin/renewals', 'Renewals', 'fa-rotate', 'members.view', null],
        ['admin/role-history', 'Role History', 'fa-clock-rotate-left', 'members.view', null],
    ],
    'Organisation' => [
        ['admin/institutions', 'Institutions', 'fa-school', 'institutions.view', null],
        ['admin/states', 'States & UTs', 'fa-map', 'territories.manage', null],
        ['admin/districts', 'Districts', 'fa-map-location-dot', 'territories.manage', null],
        ['admin/mandals', 'Mandals', 'fa-location-dot', 'territories.manage', null],
        ['admin/departments', 'Departments', 'fa-sitemap', 'departments.manage', null],
        ['admin/team', 'Our Team', 'fa-users', 'content.manage', null],
    ],
    'Programmes' => [
        ['admin/competitions', 'Competitions', 'fa-trophy', 'competitions.view', null],
        ['admin/registrations', 'Registrations', 'fa-user-plus', 'competitions.view', null],
        ['admin/submissions', 'Submissions', 'fa-file-arrow-up', 'competitions.view', null],
        ['admin/results', 'Results', 'fa-ranking-star', 'competitions.view', null],
        ['admin/quizzes', 'Quiz Rooms', 'fa-stopwatch', 'quiz.manage', null],
        ['admin/questions', 'Questions', 'fa-circle-question', 'quiz.manage', null],
        ['admin/quiz/attempts', 'Quiz Attempts', 'fa-clipboard-check', 'quiz.manage', null],
        ['admin/internships', 'Internships', 'fa-briefcase', 'internships.view', null],
        ['admin/internship-applications', 'Intern Applications', 'fa-file-lines', 'internships.view', null],
        ['admin/innovation', 'Innovation', 'fa-lightbulb', 'innovation.view', null],
    ],
    'Recognition' => [
        ['admin/certificates', 'Certificates', 'fa-certificate', 'certificates.view', null],
        ['admin/certificates/issue', 'Issue Certificate', 'fa-stamp', 'certificates.issue', null],
        ['admin/certificate-templates', 'Templates', 'fa-palette', 'certificates.templates', null],
    ],
    'Welfare & Inbox' => [
        ['admin/complaints', 'Complaints', 'fa-shield-halved', 'complaints.view', null],
        ['admin/petitions', 'Petitions', 'fa-file-signature', 'petitions.manage', null],
        ['admin/messages', 'Contact Messages', 'fa-envelope-open-text', 'messages.manage', null],
        ['admin/subscribers', 'Subscribers', 'fa-envelope-circle-check', 'subscribers.manage', null],
        ['admin/newsletter/send', 'Send Update', 'fa-paper-plane', 'subscribers.manage', null],
    ],
    'Website' => [
        ['admin/news', 'News', 'fa-newspaper', 'content.manage', null],
        ['admin/events', 'Events', 'fa-calendar-days', 'content.manage', null],
        ['admin/event-registrations', 'Event Payments', 'fa-credit-card', 'content.manage', null],
        ['admin/gallery', 'Gallery Albums', 'fa-images', 'content.manage', null],
        ['admin/gallery-items', 'Gallery Photos', 'fa-image', 'content.manage', null],
        ['admin/content', 'Page Content', 'fa-pen-nib', 'content.manage', null],
    ],
    'System' => [
        ['admin/users', 'Users', 'fa-user-gear', 'users.manage', null],
        ['admin/roles', 'Roles', 'fa-user-shield', 'roles.manage', null],
        ['admin/finance', 'Finance', 'fa-chart-pie', 'reports.view', null],
        ['admin/reports', 'Reports', 'fa-chart-column', 'reports.view', null],
        ['admin/settings', 'Settings', 'fa-sliders', 'settings.manage', null],
        ['admin/audit-logs', 'Audit Logs', 'fa-list-check', 'audit.view', null],
        ['admin/email-logs', 'E-mail Logs', 'fa-envelope', 'settings.manage', null],
        ['admin/login-attempts', 'Login Attempts', 'fa-right-to-bracket', 'audit.view', null],
    ],
];
$pending = 0;
try {
    $pending = (int) \Aisu\Core\Database::value("SELECT COUNT(*) FROM member_applications WHERE status IN ('submitted','under_review','additional_info')");
} catch (\Throwable) {
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Admin') . ' — AISU4India Admin') ?></title>
<meta name="csrf-token" content="<?= attr(csrf_token()) ?>">
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="admin-shell">
<aside class="admin-sidebar">
  <a class="brand" href="<?= url('admin') ?>">
    <img src="<?= brand_logo() ?>" alt="" width="32" height="32">
    <span>AISU<span>4</span>India<small>Admin console</small></span>
  </a>
  <nav>
    <?php foreach ($groups as $groupLabel => $items): ?>
      <?php
      $visible = array_filter($items, static fn ($item) => can($item[3]));
      if ($visible === []) {
          continue;
      }
      ?>
      <div class="admin-nav-label"><?= e($groupLabel) ?></div>
      <?php foreach ($visible as [$href, $label, $icon, $permission]): ?>
        <a class="nav-item <?= ('/' . $href === $currentPath || ($href !== 'admin' && str_starts_with($currentPath, '/' . $href))) ? 'active' : '' ?>" href="<?= url($href) ?>">
          <i class="fa-solid <?= $icon ?>"></i><?= e($label) ?>
          <?php if ($href === 'admin/applications' && $pending > 0): ?><span class="badge badge-warning"><?= $pending ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
</aside>

<div class="admin-main">
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-2">
      <span class="small text-muted-2 d-none d-md-inline">All India Students Union · Admin</span>
      <?php if ((string) setting('demo.mode', '0') === '1'): ?>
        <span class="badge badge-warning" title="Sample records are loaded. Reinstall without --demo for a clean site.">Demo data</span>
      <?php endif; ?>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a class="btn btn-sm btn-outline-navy" href="<?= url('/') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-globe me-1"></i> Website</a>
      <div class="dropdown">
        <button class="btn btn-sm btn-outline-navy dropdown-toggle" type="button" data-bs-toggle="dropdown">
          <i class="fa-regular fa-user me-1"></i><?= e($user['name'] ?? 'Account') ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="<?= url('admin/profile') ?>">My profile</a></li>
          <li><a class="dropdown-item" href="<?= url('dashboard') ?>">Member area</a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="<?= url('logout') ?>" class="px-1">
              <?= csrf_field() ?>
              <button class="dropdown-item text-danger" type="submit">Sign out</button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  </div>
  <div class="admin-content">
    <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
    <?= $content ?>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
