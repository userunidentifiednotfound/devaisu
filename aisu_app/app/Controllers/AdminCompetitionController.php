<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\IdGenerator;
use Aisu\Core\Mailer;
use Aisu\Core\Validator;

final class AdminCompetitionController extends Controller
{
    private const DIFFICULTIES = ['easy', 'medium', 'hard'];

    public function manage(string $id): string
    {
        $competition = $this->competition($id);
        $competitionId = (int) $competition['id'];
        return $this->admin('competitions/manage', [
            'title'       => 'Manage — ' . $competition['title'],
            'competition' => $competition,
            'stats'       => [
                'registrations' => (int) Database::value(
                    "SELECT COUNT(*) FROM competition_registrations WHERE competition_id = ? AND status <> 'cancelled'",
                    [$competitionId]
                ),
                'submissions' => (int) Database::value('SELECT COUNT(*) FROM competition_submissions WHERE competition_id = ?', [$competitionId]),
                'results'     => (int) Database::value('SELECT COUNT(*) FROM competition_results WHERE competition_id = ?', [$competitionId]),
                'published'   => (int) Database::value('SELECT COUNT(*) FROM competition_results WHERE competition_id = ? AND published_at IS NOT NULL', [$competitionId]),
                'questions'   => (int) Database::value('SELECT COUNT(*) FROM quiz_questions WHERE competition_id = ?', [$competitionId]),
                'certificates'=> (int) Database::value('SELECT COUNT(*) FROM certificates WHERE competition_id = ?', [$competitionId]),
            ],
        ]);
    }

    public function questions(string $id): string
    {
        $competition = $this->competition($id);
        return $this->admin('competitions/questions', [
            'title'       => 'Questions — ' . $competition['title'],
            'competition' => $competition,
            'questions'   => Database::fetchAll(
                'SELECT * FROM quiz_questions WHERE competition_id = ? ORDER BY id DESC',
                [(int) $competition['id']]
            ),
            'difficulties' => self::DIFFICULTIES,
            'errors'      => $this->takeErrors(),
        ]);
    }

    public function storeQuestion(string $id): string
    {
        $competition = $this->competition($id);
        $data = [
            'question'       => (string) $this->post('question', ''),
            'option_a'       => (string) $this->post('option_a', ''),
            'option_b'       => (string) $this->post('option_b', ''),
            'option_c'       => (string) $this->post('option_c', ''),
            'option_d'       => (string) $this->post('option_d', ''),
            'correct_option' => strtoupper((string) $this->post('correct_option', 'A')),
            'marks'          => max(1, $this->int('marks', 1)),
            'difficulty'     => (string) $this->post('difficulty', 'medium'),
            'explanation'    => (string) $this->post('explanation', ''),
            'is_active'      => !empty($_POST['is_active']) ? 1 : 0,
        ];
        $errors = array_filter([
            'question' => Validator::required($data['question']),
            'option_a' => Validator::required($data['option_a']),
            'option_b' => Validator::required($data['option_b']),
            'option_c' => Validator::required($data['option_c']),
            'option_d' => Validator::required($data['option_d']),
            'correct_option' => in_array($data['correct_option'], ['A', 'B', 'C', 'D'], true) ? null : 'Choose A, B, C or D.',
            'difficulty' => in_array($data['difficulty'], self::DIFFICULTIES, true) ? null : 'Choose a difficulty.',
        ]);
        if ($errors) {
            return $this->failed($errors, 'admin/competitions/' . $competition['id'] . '/questions');
        }
        Database::insert('quiz_questions', array_merge($data, [
            'competition_id' => (int) $competition['id'],
            'created_at'     => now(),
            'updated_at'     => now(),
        ]));
        Audit::log(Auth::id(), 'competition_question_added', 'competition', (int) $competition['id'], $data['question']);
        flash('success', 'Question added to this competition.');
        return redirect('admin/competitions/' . $competition['id'] . '/questions');
    }

    public function destroyQuestion(string $id, string $question): string
    {
        $competition = $this->competition($id);
        $row = Database::fetch(
            'SELECT id FROM quiz_questions WHERE id = ? AND competition_id = ?',
            [(int) $question, (int) $competition['id']]
        );
        if (!$row) {
            flash('error', 'Question not found for this competition.');
        } else {
            Database::delete('quiz_questions', 'id = ?', [(int) $row['id']]);
            Audit::log(Auth::id(), 'competition_question_deleted', 'competition', (int) $competition['id'], 'Question #' . (int) $row['id']);
            flash('success', 'Question deleted.');
        }
        return redirect('admin/competitions/' . $competition['id'] . '/questions');
    }

    public function createTeamForm(string $id): string
    {
        $competition = $this->competition($id);
        return $this->admin('competitions/team', [
            'title'       => 'Create Team — ' . $competition['title'],
            'competition' => $competition,
            'states'      => Database::fetchAll('SELECT id, name FROM states WHERE is_active = 1 ORDER BY name'),
            'errors'      => $this->takeErrors(),
        ]);
    }

    public function createTeam(string $id): string
    {
        $competition = $this->competition($id);
        $data = [
            'team_name'        => (string) $this->post('team_name', ''),
            'participant_name' => (string) $this->post('participant_name', ''),
            'email'            => strtolower((string) $this->post('email', '')),
            'mobile'           => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'institution_name' => (string) $this->post('institution_name', ''),
            'state_id'         => $this->int('state_id') ?: null,
            'district_id'      => $this->int('district_id') ?: null,
            'category'         => (string) $this->post('category', ''),
        ];
        $errors = array_filter([
            'team_name'        => Validator::required($data['team_name']),
            'participant_name' => Validator::required($data['participant_name']),
            'email'            => Validator::email($data['email']),
            'mobile'           => $data['mobile'] === '' ? null : Validator::mobile($data['mobile']),
        ]);
        if (Database::value(
            'SELECT id FROM competition_registrations WHERE competition_id = ? AND LOWER(email) = ?',
            [(int) $competition['id'], $data['email']]
        )) {
            $errors['email'] = 'A registration with this e-mail already exists for this competition.';
        }
        if ($errors) {
            return $this->failed($errors, 'admin/competitions/' . $competition['id'] . '/teams/create');
        }
        $registrationNo = IdGenerator::next('AISUREG' . strtoupper((string) $competition['program_code']), '', 5);
        Database::insert('competition_registrations', array_merge($data, [
            'registration_no' => $registrationNo,
            'competition_id'  => (int) $competition['id'],
            'status'          => 'registered',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]));
        Mailer::sendTemplate('competition_registered', $data['email'], [
            'Name'           => $data['participant_name'],
            'Competition'    => $competition['title'],
            'RegistrationNo' => $registrationNo,
        ], 'Team registered — ' . $registrationNo, '<p>Dear {{Name}},</p><p>Your team <strong>' . e($data['team_name']) . '</strong> is registered for <strong>{{Competition}}</strong>. Registration number: <strong>{{RegistrationNo}}</strong>.</p>');
        Audit::log(Auth::id(), 'competition_team_created', 'competition', (int) $competition['id'], $data['team_name']);
        flash('success', 'Team registered with number ' . $registrationNo . '.');
        return redirect('admin/competitions/' . $competition['id'] . '/manage');
    }

    public function resultsForm(string $id): string
    {
        $competition = $this->competition($id);
        $rows = Database::fetchAll(
            'SELECT r.id, r.registration_no, r.participant_name, r.team_name, r.institution_name,
                    res.id AS result_id, res.position, res.score, res.time_taken_seconds, res.award, res.published_at
             FROM competition_registrations r
             LEFT JOIN competition_results res ON res.competition_id = r.competition_id AND res.registration_id = r.id
             WHERE r.competition_id = ? AND r.status <> \'cancelled\'
             ORDER BY r.participant_name ASC',
            [(int) $competition['id']]
        );
        return $this->admin('competitions/results', [
            'title'       => 'Submit Results — ' . $competition['title'],
            'competition' => $competition,
            'rows'        => $rows,
            'errors'      => $this->takeErrors(),
        ]);
    }

    public function saveResults(string $id): string
    {
        $competition = $this->competition($id);
        $registrations = Database::fetchAll(
            "SELECT id FROM competition_registrations WHERE competition_id = ? AND status <> 'cancelled'",
            [(int) $competition['id']]
        );
        $positions = is_array($_POST['position'] ?? null) ? $_POST['position'] : [];
        $scores = is_array($_POST['score'] ?? null) ? $_POST['score'] : [];
        $times = is_array($_POST['time'] ?? null) ? $_POST['time'] : [];
        $awards = is_array($_POST['award'] ?? null) ? $_POST['award'] : [];
        $saved = 0;
        foreach ($registrations as $registration) {
            $regId = (int) $registration['id'];
            $position = trim((string) ($positions[$regId] ?? ''));
            $score = trim((string) ($scores[$regId] ?? ''));
            $time = trim((string) ($times[$regId] ?? ''));
            $award = trim((string) ($awards[$regId] ?? ''));
            if ($position === '' && $score === '' && $time === '' && $award === '') {
                continue;
            }
            $payload = [
                'position'           => $position === '' ? 0 : max(0, (int) $position),
                'score'              => $score === '' ? null : (float) $score,
                'time_taken_seconds' => $time === '' ? null : max(0, (int) $time),
                'award'              => $award === '' ? null : mb_substr($award, 0, 120),
            ];
            $existing = Database::fetch(
                'SELECT id FROM competition_results WHERE competition_id = ? AND registration_id = ? LIMIT 1',
                [(int) $competition['id'], $regId]
            );
            if ($existing) {
                Database::update('competition_results', $payload, 'id = ?', [(int) $existing['id']]);
            } else {
                Database::insert('competition_results', array_merge($payload, [
                    'competition_id' => (int) $competition['id'],
                    'registration_id' => $regId,
                    'published_at'   => null,
                    'created_at'     => now(),
                ]));
            }
            $saved++;
        }
        Audit::log(Auth::id(), 'competition_results_saved', 'competition', (int) $competition['id'], $saved . ' rows');
        flash('success', $saved . ' result row(s) saved. Declare winners, then publish the leaderboard.');
        return redirect('admin/competitions/' . $competition['id'] . '/results');
    }

    public function declareWinners(string $id): string
    {
        $competition = $this->competition($id);
        $results = Database::fetchAll(
            'SELECT * FROM competition_results WHERE competition_id = ?',
            [(int) $competition['id']]
        );
        if (!$results) {
            flash('error', 'Submit results before declaring winners.');
            return redirect('admin/competitions/' . $competition['id'] . '/manage');
        }
        usort($results, static function (array $a, array $b): int {
            $aScore = $a['score'] === null ? -INF : (float) $a['score'];
            $bScore = $b['score'] === null ? -INF : (float) $b['score'];
            if ($aScore !== $bScore) {
                return $aScore < $bScore ? 1 : -1;
            }
            $aTime = $a['time_taken_seconds'] === null ? PHP_INT_MAX : (int) $a['time_taken_seconds'];
            $bTime = $b['time_taken_seconds'] === null ? PHP_INT_MAX : (int) $b['time_taken_seconds'];
            return $aTime <=> $bTime;
        });
        $awards = [1 => 'Winner', 2 => 'Runner-up', 3 => 'Second Runner-up'];
        foreach ($results as $index => $result) {
            $position = $index + 1;
            Database::update('competition_results', [
                'position' => $position,
                'award'    => $awards[$position] ?? null,
            ], 'id = ?', [(int) $result['id']]);
        }
        Database::update('competitions', ['status' => 'completed', 'updated_at' => now()], 'id = ?', [(int) $competition['id']]);
        Audit::log(Auth::id(), 'competition_winners_declared', 'competition', (int) $competition['id'], count($results) . ' ranked');
        flash('success', 'Winners and runners declared from the submitted scores. Publish the leaderboard when ready.');
        return redirect('admin/competitions/' . $competition['id'] . '/manage');
    }

    public function publishLeaderboard(string $id): string
    {
        $competition = $this->competition($id);
        $count = (int) Database::value('SELECT COUNT(*) FROM competition_results WHERE competition_id = ?', [(int) $competition['id']]);
        if ($count === 0) {
            flash('error', 'There are no results to publish yet.');
            return redirect('admin/competitions/' . $competition['id'] . '/manage');
        }
        Database::run(
            'UPDATE competition_results SET published_at = ? WHERE competition_id = ?',
            [now(), (int) $competition['id']]
        );
        Database::update('competitions', ['status' => 'completed', 'updated_at' => now()], 'id = ?', [(int) $competition['id']]);
        Audit::log(Auth::id(), 'competition_leaderboard_published', 'competition', (int) $competition['id'], $count . ' rows');
        flash('success', 'Leaderboard published. Results are now visible on the public competition page.');
        return redirect('admin/competitions/' . $competition['id'] . '/manage');
    }

    public function issueParticipationCertificates(string $id): string
    {
        $competition = $this->competition($id);
        $registrations = Database::fetchAll(
            "SELECT r.* FROM competition_registrations r
             WHERE r.competition_id = ? AND r.status <> 'cancelled'
               AND NOT EXISTS (
                   SELECT 1 FROM certificates c
                   WHERE c.competition_id = r.competition_id AND c.registration_id = r.id
                     AND c.certificate_type = 'Participation'
               )
             ORDER BY r.id ASC",
            [(int) $competition['id']]
        );
        $issued = 0;
        foreach ($registrations as $registration) {
            $this->issueCertificate($competition, $registration, 'Participation', (string) $competition['title']);
            $issued++;
        }
        Audit::log(Auth::id(), 'competition_participation_certificates', 'competition', (int) $competition['id'], $issued . ' issued');
        flash($issued > 0 ? 'success' : 'error', $issued > 0
            ? $issued . ' participation certificate(s) issued.'
            : 'No new participation certificates were needed.');
        return redirect('admin/competitions/' . $competition['id'] . '/manage');
    }

    public function issueWinnerCertificates(string $id): string
    {
        $competition = $this->competition($id);
        $results = Database::fetchAll(
            'SELECT res.*, r.participant_name, r.email, r.registration_no
             FROM competition_results res
             INNER JOIN competition_registrations r ON r.id = res.registration_id
             WHERE res.competition_id = ? AND res.position BETWEEN 1 AND 3
             ORDER BY res.position ASC',
            [(int) $competition['id']]
        );
        if (!$results) {
            flash('error', 'Declare winners and runners before issuing their certificates.');
            return redirect('admin/competitions/' . $competition['id'] . '/manage');
        }
        $issued = 0;
        foreach ($results as $result) {
            $type = (int) $result['position'] === 1 ? 'Winner' : 'Merit';
            $existing = Database::value(
                'SELECT id FROM certificates WHERE competition_id = ? AND registration_id = ? AND certificate_type IN (?, ?)',
                [(int) $competition['id'], (int) $result['registration_id'], 'Winner', 'Merit']
            );
            if ($existing) {
                continue;
            }
            $label = $result['award'] ?: ((int) $result['position'] === 1 ? 'Winner' : 'Runner-up');
            $certNo = $this->issueCertificate($competition, [
                'id'               => (int) $result['registration_id'],
                'participant_name' => (string) $result['participant_name'],
                'email'            => (string) $result['email'],
                'user_id'          => null,
            ], $type, $competition['title'] . ' — ' . $label);
            Database::update('competition_results', ['certificate_no' => $certNo], 'id = ?', [(int) $result['id']]);
            $issued++;
        }
        Audit::log(Auth::id(), 'competition_winner_certificates', 'competition', (int) $competition['id'], $issued . ' issued');
        flash($issued > 0 ? 'success' : 'error', $issued > 0
            ? $issued . ' winner/runner certificate(s) issued.'
            : 'Winner/runner certificates already exist.');
        return redirect('admin/competitions/' . $competition['id'] . '/manage');
    }

    private function issueCertificate(array $competition, array $registration, string $type, string $programName): string
    {
        $certificateNo = IdGenerator::certificate((string) $competition['program_code']);
        $verification = strtoupper(substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, 10));
        $certificateId = Database::insert('certificates', [
            'certificate_no'    => $certificateNo,
            'certificate_type'  => $type,
            'program_name'      => mb_substr($programName, 0, 190),
            'program_code'      => strtoupper((string) $competition['program_code']),
            'recipient_name'    => (string) $registration['participant_name'],
            'recipient_email'   => $registration['email'] ?: null,
            'competition_id'    => (int) $competition['id'],
            'registration_id'   => (int) $registration['id'],
            'issue_date'        => date('Y-m-d'),
            'status'            => 'issued',
            'verification_code' => $verification,
            'issued_by'         => Auth::id(),
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
        Database::insert('certificate_generation_logs', [
            'certificate_id' => $certificateId,
            'total'          => 1,
            'generated_by'   => Auth::id(),
            'status'         => 'completed',
            'notes'          => 'Competition batch: ' . $programName,
            'created_at'     => now(),
        ]);
        return $certificateNo;
    }

    private function competition(string $id): array
    {
        $competition = Database::fetch('SELECT * FROM competitions WHERE id = ?', [(int) $id]);
        if (!$competition) {
            flash('error', 'Competition not found.');
            redirect('admin/competitions');
            exit;
        }
        return $competition;
    }
}
