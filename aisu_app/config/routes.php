<?php
declare(strict_types=1);

use Aisu\Core\Router;

/** @var Router $r */
$r = new Router();

/* ------------------------------------------------------------------ Public */
$r->get('/', 'HomeController@index');
$r->get('about', 'PageController@about');
$r->get('team', 'PageController@team');
$r->get('initiatives', 'PageController@initiatives');
$r->get('events', 'EventController@index');
$r->post('events/payment/verify', 'EventController@verify', ['csrf']);
$r->post('webhooks/razorpay', 'EventController@webhook');
$r->get('events/{slug}/register', 'EventController@registerForm');
$r->post('events/{slug}/register', 'EventController@register', ['csrf']);
$r->get('events/{slug}/pay/{no}', 'EventController@pay');

$r->get('news', 'NewsController@index');
$r->get('news/{slug}', 'NewsController@show');

$r->get('gallery', 'GalleryController@index');
$r->get('gallery/{slug}', 'GalleryController@album');
$r->get('results', 'GalleryController@results');

$r->get('competitions', 'CompetitionController@index');
$r->get('competitions/{slug}', 'CompetitionController@show');
$r->get('competitions/{slug}/register', 'CompetitionController@registerForm');
$r->post('competitions/{slug}/register', 'CompetitionController@register', ['csrf']);
$r->get('competitions/{slug}/submit', 'CompetitionController@submitForm');
$r->post('competitions/{slug}/submit', 'CompetitionController@submit', ['csrf']);

$r->get('join', 'JoinController@index');
$r->get('join/primary', 'JoinController@primaryForm');
$r->post('join/primary', 'JoinController@primarySubmit', ['csrf']);
$r->get('join/student', 'JoinController@studentForm');
$r->post('join/student', 'JoinController@studentSubmit', ['csrf']);
$r->get('join/affiliation', 'JoinController@affiliationForm');
$r->post('join/affiliation', 'JoinController@affiliationSubmit', ['csrf']);
$r->get('join/innovation', 'JoinController@innovationForm');
$r->post('join/innovation', 'JoinController@innovationSubmit', ['csrf']);

$r->get('complaints', 'ComplaintController@index');
$r->post('complaints', 'ComplaintController@store', ['csrf']);
$r->get('complaints/track', 'ComplaintController@trackForm');
$r->post('complaints/track', 'ComplaintController@track', ['csrf']);

$r->get('petitions', 'PetitionController@index');
$r->get('petitions/create', 'PetitionController@create');
$r->post('petitions', 'PetitionController@store', ['csrf']);
$r->get('petitions/{id}', 'PetitionController@show');
$r->post('petitions/{id}/support', 'PetitionController@support', ['csrf']);

$r->get('internships', 'InternshipController@index');
$r->get('internships/{slug}', 'InternshipController@show');
$r->post('internships/{slug}/apply', 'InternshipController@apply', ['csrf']);

$r->get('verify', 'CertificateController@verifyForm');
$r->post('verify', 'CertificateController@verify', ['csrf']);
$r->get('certificates/{no}/download', 'CertificateController@download');

$r->get('contact', 'ContactController@index');
$r->post('contact', 'ContactController@store', ['csrf']);
$r->post('newsletter', 'ContactController@subscribe', ['csrf']);

/* -------------------------------------------------------------------- Quiz */
$r->get('quiz', 'QuizController@index');
$r->get('quiz/leaderboard/{code}', 'QuizController@leaderboard');
$r->post('quiz/join', 'QuizController@join', ['csrf']);
$r->get('quiz/attempt/{id}', 'QuizController@attempt', ['auth']);
$r->post('quiz/answer', 'QuizController@answer', ['auth', 'csrf']);
$r->post('quiz/submit', 'QuizController@submit', ['auth', 'csrf']);
$r->post('quiz/event', 'QuizController@event', ['auth', 'csrf']);

/* -------------------------------------------------------------------- Auth */
$r->group('', static function (Router $r): void {
    $r->get('login', 'AuthController@loginForm', ['guest']);
    $r->post('login', 'AuthController@login', ['csrf']);
    $r->get('register', 'AuthController@registerForm', ['guest']);
    $r->post('register', 'AuthController@register', ['csrf']);
    $r->post('logout', 'AuthController@logout', ['auth', 'csrf']);
    $r->get('forgot-password', 'AuthController@forgotForm', ['guest']);
    $r->post('forgot-password', 'AuthController@forgot', ['csrf']);
    $r->get('reset-password/{token}', 'AuthController@resetForm', ['guest']);
    $r->post('reset-password', 'AuthController@reset', ['csrf']);
    $r->get('activate/{token}', 'AuthController@activate');
});

/* --------------------------------------------------------- Member dashboard */
$r->group('dashboard', static function (Router $r): void {
    $r->get('', 'DashboardController@index');
    $r->get('profile', 'DashboardController@profile');
    $r->post('profile', 'DashboardController@updateProfile', ['csrf']);
    $r->get('membership', 'DashboardController@membership');
    $r->get('applications', 'DashboardController@applications');
    $r->get('complaints', 'DashboardController@complaints');
    $r->get('certificates', 'DashboardController@certificates');
    $r->get('notifications', 'DashboardController@notifications');
    $r->post('notifications/read', 'DashboardController@readNotifications', ['csrf']);
    $r->get('quiz', 'DashboardController@quizHistory');
}, ['auth']);

/* ---------------------------------------------------------- Admin portal */
$r->group('admin', static function (Router $r): void {
    $r->get('', 'AdminController@dashboard', ['perm:dashboard.view']);

    $r->get('profile', 'AdminController@profile');
    $r->post('profile', 'AdminController@updateProfile', ['csrf']);

    $r->get('applications', 'AdminApplicationController@index', ['perm:applications.view']);
    $r->get('applications/{id}', 'AdminApplicationController@show', ['perm:applications.view']);
    $r->post('applications/{id}/status', 'AdminApplicationController@status', ['perm:applications.review', 'csrf']);
    $r->get('applications/{id}/pdf', 'AdminApplicationController@pdf', ['perm:applications.view']);
    $r->get('applications/{id}/file/{field}', 'AdminApplicationController@document', ['perm:applications.view']);

    $r->get('complaints', 'AdminComplaintController@index', ['perm:complaints.view']);
    $r->get('complaints/{id}', 'AdminComplaintController@show', ['perm:complaints.view']);
    $r->post('complaints/{id}', 'AdminComplaintController@update', ['perm:complaints.respond', 'csrf']);
    $r->post('complaints/{id}/allocate', 'AdminComplaintController@allocateState', ['perm:complaints.respond', 'csrf']);
    $r->post('complaints/{id}/assign-district', 'AdminComplaintController@assignDistrict', ['perm:complaints.respond', 'csrf']);

    $r->get('competitions/{id}/manage', 'AdminCompetitionController@manage', ['perm:competitions.manage']);
    $r->get('competitions/{id}/questions', 'AdminCompetitionController@questions', ['perm:competitions.manage']);
    $r->post('competitions/{id}/questions', 'AdminCompetitionController@storeQuestion', ['perm:competitions.manage', 'csrf']);
    $r->post('competitions/{id}/questions/{question}/delete', 'AdminCompetitionController@destroyQuestion', ['perm:competitions.manage', 'csrf']);
    $r->get('competitions/{id}/teams/create', 'AdminCompetitionController@createTeamForm', ['perm:competitions.manage']);
    $r->post('competitions/{id}/teams', 'AdminCompetitionController@createTeam', ['perm:competitions.manage', 'csrf']);
    $r->get('competitions/{id}/results', 'AdminCompetitionController@resultsForm', ['perm:competitions.manage']);
    $r->post('competitions/{id}/results', 'AdminCompetitionController@saveResults', ['perm:competitions.manage', 'csrf']);
    $r->post('competitions/{id}/declare-winners', 'AdminCompetitionController@declareWinners', ['perm:competitions.manage', 'csrf']);
    $r->post('competitions/{id}/publish', 'AdminCompetitionController@publishLeaderboard', ['perm:competitions.manage', 'csrf']);
    $r->post('competitions/{id}/certificates/participation', 'AdminCompetitionController@issueParticipationCertificates', ['perm:competitions.manage', 'csrf']);
    $r->post('competitions/{id}/certificates/winners', 'AdminCompetitionController@issueWinnerCertificates', ['perm:competitions.manage', 'csrf']);

    $r->get('certificates/issue', 'AdminCertificateController@issueForm', ['perm:certificates.issue']);
    $r->post('certificates/issue', 'AdminCertificateController@issue', ['perm:certificates.issue', 'csrf']);
    $r->post('certificates/{id}/revoke', 'AdminCertificateController@revoke', ['perm:certificates.revoke', 'csrf']);
    $r->get('certificates/{id}/pdf', 'AdminCertificateController@pdf', ['perm:certificates.view']);

    $r->get('quiz/attempts', 'AdminQuizController@attempts', ['perm:quiz.manage']);
    $r->get('quiz/attempts/{id}', 'AdminQuizController@show', ['perm:quiz.manage']);

    $r->post('primary-members/{id}/renew', 'AdminMembershipController@renew', ['perm:members.edit', 'csrf']);
    $r->get('primary-members/{id}/card', 'AdminMembershipController@card', ['perm:members.view']);

    $r->get('reports', 'AdminReportController@index', ['perm:reports.view']);
    $r->get('reports/export', 'AdminReportController@export', ['perm:exports.run']);
    $r->get('finance', 'AdminFinanceController@index', ['perm:reports.view']);

    $r->get('settings', 'AdminSettingsController@index', ['perm:settings.manage']);
    $r->post('settings', 'AdminSettingsController@save', ['perm:settings.manage', 'csrf']);

    $r->get('content', 'AdminContentController@index', ['perm:content.manage']);
    $r->post('content', 'AdminContentController@save', ['perm:content.manage', 'csrf']);

    $r->get('users/{id}/roles', 'AdminUserRoleController@edit', ['perm:users.manage']);
    $r->post('users/{id}/roles', 'AdminUserRoleController@update', ['perm:users.manage', 'csrf']);
    $r->post('users/{id}/roles/{assignment}/delete', 'AdminUserRoleController@destroy', ['perm:users.manage', 'csrf']);

    $r->get('petitions/{id}/proof/{photo}', 'AdminPetitionController@photo', ['perm:petitions.manage']);
    $r->get('petitions/{id}', 'AdminPetitionController@show', ['perm:petitions.manage']);

    $r->get('newsletter/send', 'AdminNewsletterController@compose', ['perm:subscribers.manage']);
    $r->post('newsletter/send', 'AdminNewsletterController@send', ['perm:subscribers.manage', 'csrf']);

    $r->get('export/{resource}', 'ResourceController@export', ['perm:exports.run']);
    $r->get('{resource}', 'ResourceController@index');
    $r->get('{resource}/create', 'ResourceController@create');
    $r->post('{resource}', 'ResourceController@store', ['csrf']);
    $r->get('{resource}/{id}/edit', 'ResourceController@edit');
    $r->post('{resource}/{id}', 'ResourceController@update', ['csrf']);
    $r->post('{resource}/{id}/delete', 'ResourceController@destroy', ['csrf']);
}, ['admin']);

return $r;
