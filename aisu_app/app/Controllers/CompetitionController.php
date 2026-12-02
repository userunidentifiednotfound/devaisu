<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\IdGenerator;
use Aisu\Core\Mailer;
use Aisu\Core\Upload;
use Aisu\Core\Validator;

final class CompetitionController extends Controller
{
    public function index(): string
    {
        $competitions = Database::fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM competition_registrations r WHERE r.competition_id = c.id AND r.status <> 'cancelled') AS registered
             FROM competitions c WHERE c.status IN ('published','closed','completed')
             ORDER BY CASE WHEN c.status = 'published' THEN 0 ELSE 1 END, c.start_date DESC"
        );
        return $this->view('competitions/index', [
            'title'        => 'Competitions',
            'competitions' => $competitions,
        ]);
    }

    public function show(string $slug): string
    {
        $competition = Database::fetch(
            "SELECT * FROM competitions WHERE slug = ? AND status IN ('published','closed','completed')",
            [$slug]
        );
        if (!$competition) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Competition not found']);
        }
        $registered = (int) Database::value(
            "SELECT COUNT(*) FROM competition_registrations WHERE competition_id = ? AND status <> 'cancelled'",
            [(int) $competition['id']]
        );
        $results = Database::fetchAll(
            "SELECT r.*, reg.participant_name, reg.institution_name FROM competition_results r
             LEFT JOIN competition_registrations reg ON reg.id = r.registration_id
             WHERE r.competition_id = ? AND r.published_at IS NOT NULL ORDER BY r.position ASC",
            [(int) $competition['id']]
        );
        return $this->view('competitions/show', [
            'title'       => (string) $competition['title'],
            'competition' => $competition,
            'registered'  => $registered,
            'results'     => $results,
            'metaDescription' => mb_substr(strip_tags((string) ($competition['description'] ?? '')), 0, 155),
        ]);
    }

    public function registerForm(string $slug): string
    {
        $competition = $this->findOpen($slug);
        if (!$competition) {
            flash('error', 'Registration is not open for this competition.');
            return redirect('competitions');
        }
        return $this->view('competitions/register', [
            'title'       => 'Register — ' . $competition['title'],
            'competition' => $competition,
            'states'      => Database::fetchAll('SELECT id, name FROM states WHERE is_active = 1 ORDER BY name'),
            'errors'      => $this->takeErrors(),
        ]);
    }

    public function register(string $slug): string
    {
        $competition = $this->findOpen($slug);
        if (!$competition) {
            flash('error', 'Registration is not open for this competition.');
            return redirect('competitions');
        }
        $data = [
            'participant_name' => (string) $this->post('participant_name', ''),
            'email'            => strtolower((string) $this->post('email', '')),
            'mobile'           => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'institution_name' => (string) $this->post('institution_name', ''),
            'state_id'         => $this->int('state_id') ?: null,
            'district_id'      => $this->int('district_id') ?: null,
            'category'         => (string) $this->post('category', ''),
            'team_name'        => (string) $this->post('team_name', ''),
        ];
        $errors = array_filter([
            'participant_name' => Validator::required($data['participant_name']),
            'email'            => Validator::email($data['email']),
            'mobile'           => Validator::mobile($data['mobile']),
            'institution_name' => Validator::required($data['institution_name']),
        ]);
        if (Database::value(
            'SELECT id FROM competition_registrations WHERE competition_id = ? AND LOWER(email) = ?',
            [(int) $competition['id'], $data['email']]
        )) {
            $errors['email'] = 'This e-mail is already registered for this competition.';
        }
        $count = (int) Database::value("SELECT COUNT(*) FROM competition_registrations WHERE competition_id = ? AND status <> 'cancelled'", [(int) $competition['id']]);
        if ($competition['max_participants'] !== null && $count >= (int) $competition['max_participants']) {
            flash('error', 'This competition has reached its participant limit.');
            return redirect('competitions/' . $slug);
        }
        if ($errors) {
            return $this->failed($errors, 'competitions/' . $slug . '/register');
        }

        $registrationNo = IdGenerator::next('AISUREG' . strtoupper((string) $competition['program_code']), '', 5);
        $id = Database::insert('competition_registrations', array_merge($data, [
            'registration_no' => $registrationNo,
            'competition_id'  => (int) $competition['id'],
            'user_id'         => auth_id(),
            'status'          => 'registered',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]));
        Mailer::sendTemplate('competition_registered', $data['email'], [
            'Name'           => $data['participant_name'],
            'Competition'    => $competition['title'],
            'RegistrationNo' => $registrationNo,
        ], 'Registration confirmed — ' . $registrationNo, '<p>Dear {{Name}},</p><p>You are registered for <strong>{{Competition}}</strong>. Your registration number is <strong>{{RegistrationNo}}</strong>. Keep it safe; you will need it to submit your entry.</p>');
        Audit::log(auth_id(), 'competition_registered', 'competition_registration', $id, $registrationNo);
        clear_old();
        return $this->view('competitions/success', [
            'title'          => 'Registration confirmed',
            'competition'    => $competition,
            'registrationNo' => $registrationNo,
        ]);
    }

    public function submitForm(string $slug): string
    {
        $competition = $this->findOpen($slug, false);
        if (!$competition) {
            flash('error', 'Submissions are closed for this competition.');
            return redirect('competitions');
        }
        return $this->view('competitions/submit', [
            'title'       => 'Submit your entry — ' . $competition['title'],
            'competition' => $competition,
            'errors'      => $this->takeErrors(),
        ]);
    }

    public function submit(string $slug): string
    {
        $competition = $this->findOpen($slug, false);
        if (!$competition) {
            flash('error', 'Submissions are closed for this competition.');
            return redirect('competitions');
        }
        $registrationNo = strtoupper(trim((string) $this->post('registration_no', '')));
        $email = strtolower(trim((string) $this->post('email', '')));
        $registration = Database::fetch(
            'SELECT * FROM competition_registrations WHERE registration_no = ? AND LOWER(email) = ? AND competition_id = ?',
            [$registrationNo, $email, (int) $competition['id']]
        );
        if (!$registration) {
            return $this->failed(['registration_no' => 'No matching registration found. Check the number and e-mail used to register.'], 'competitions/' . $slug . '/submit');
        }
        $data = [
            'title'       => (string) $this->post('title', ''),
            'description' => (string) $this->post('description', ''),
            'link'        => (string) $this->post('link', ''),
        ];
        $errors = array_filter([
            'title' => Validator::required($data['title']),
            'description' => Validator::length($data['description'], 0, 5000, 'Description'),
        ]);
        $file = $this->file('file');
        $filePath = null;
        if ($file !== null) {
            $result = Upload::storePrivate($file, 'submissions', ['pdf', 'jpg', 'jpeg', 'png'], 10485760);
            if ($result['ok']) {
                $filePath = $result['path'];
            } else {
                $errors['file'] = $result['error'];
            }
        }
        if ($data['link'] === '' && $filePath === null) {
            $errors['file'] = 'Attach a file or provide a link to your entry.';
        }
        if ($errors) {
            return $this->failed($errors, 'competitions/' . $slug . '/submit');
        }
        Database::insert('competition_submissions', [
            'registration_id' => (int) $registration['id'],
            'competition_id'  => (int) $competition['id'],
            'title'           => $data['title'],
            'description'     => $data['description'],
            'file_path'       => $filePath,
            'link'            => $data['link'],
            'submitted_at'    => now(),
            'status'          => 'submitted',
        ]);
        Audit::log(auth_id(), 'competition_submission', 'competition_registration', (int) $registration['id'], $registrationNo);
        flash('success', 'Your entry has been submitted for evaluation.');
        return redirect('competitions/' . $slug);
    }

    private function findOpen(string $slug, bool $checkDeadline = true): ?array
    {
        $competition = Database::fetch("SELECT * FROM competitions WHERE slug = ? AND status = 'published'", [$slug]);
        if (!$competition) {
            return null;
        }
        if ($checkDeadline && $competition['registration_deadline'] !== null
            && strtotime((string) $competition['registration_deadline']) < time()) {
            return null;
        }
        return $competition;
    }
}
