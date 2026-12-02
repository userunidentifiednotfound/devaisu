<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;

final class QuizController extends Controller
{
    public function leaderboard(string $code): string
    {
        $room = Database::fetch("SELECT * FROM quiz_rooms WHERE code = ?", [strtoupper($code)]);
        if (!$room) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Quiz room not found']);
        }
        $attempts = Database::fetchAll(
            "SELECT a.*, u.name AS user_name
             FROM quiz_attempts a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.quiz_room_id = ? AND a.status IN ('submitted','expired')
             ORDER BY a.score DESC, a.duration_seconds ASC, a.submitted_at ASC",
            [(int) $room['id']]
        );
        return $this->view('quiz/leaderboard', [
            'title'    => 'Leaderboard — ' . $room['name'],
            'room'     => $room,
            'attempts' => $attempts,
        ]);
    }

    public function index(): string
    {
        $rooms = Database::fetchAll(
            "SELECT * FROM quiz_rooms WHERE status = 'open' ORDER BY starts_at ASC, id DESC"
        );
        $attempts = Auth::check()
            ? Database::fetchAll(
                'SELECT a.*, r.name AS room_name FROM quiz_attempts a LEFT JOIN quiz_rooms r ON r.id = a.quiz_room_id
                 WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 10',
                [Auth::id()]
            )
            : [];
        return $this->view('quiz/index', [
            'title'    => 'Quiz Portal',
            'rooms'    => $rooms,
            'attempts' => $attempts,
            'errors'   => $this->takeErrors(),
        ]);
    }

    public function join(): string
    {
        if (!Auth::check()) {
            $_SESSION['_intended'] = '/quiz';
            flash('error', 'Sign in to join a quiz room.');
            return redirect('login');
        }
        $code = strtoupper(trim((string) $this->post('code', '')));
        $room = Database::fetch("SELECT * FROM quiz_rooms WHERE code = ? AND status = 'open'", [$code]);
        if (!$room) {
            flash('error', 'No open quiz room matches that code.');
            return redirect('quiz');
        }
        $now = time();
        if ($room['starts_at'] !== null && strtotime((string) $room['starts_at']) > $now) {
            flash('error', 'This quiz has not started yet. It opens at ' . fmt_datetime((string) $room['starts_at']) . '.');
            return redirect('quiz');
        }
        if ($room['ends_at'] !== null && strtotime((string) $room['ends_at']) < $now) {
            flash('error', 'This quiz has closed.');
            return redirect('quiz');
        }
        $existing = Database::fetch(
            "SELECT * FROM quiz_attempts WHERE user_id = ? AND quiz_room_id = ? AND status = 'in_progress' LIMIT 1",
            [Auth::id(), (int) $room['id']]
        );
        if ($existing) {
            return redirect('quiz/attempt/' . $existing['id']);
        }
        $finished = Database::value(
            "SELECT COUNT(*) FROM quiz_attempts WHERE user_id = ? AND quiz_room_id = ? AND status IN ('submitted','expired')",
            [Auth::id(), (int) $room['id']]
        );
        if ($finished) {
            flash('error', 'You have already completed this quiz.');
            return redirect('quiz');
        }

        $questionIds = array_column(
            Database::fetchAll('SELECT id FROM quiz_questions WHERE is_active = 1 ORDER BY id ASC'),
            'id'
        );
        if (count($questionIds) < 1) {
            flash('error', 'This quiz has no questions yet. Contact the organiser.');
            return redirect('quiz');
        }
        shuffle($questionIds);
        $questionIds = array_slice($questionIds, 0, max(1, (int) $room['question_count']));
        $duration = max(60, (int) $room['duration_seconds']);
        $nowSql = now();

        $attemptId = Database::transaction(static function () use ($room, $questionIds, $duration, $nowSql): int {
            $id = Database::insert('quiz_attempts', [
                'user_id'         => Auth::id(),
                'quiz_room_id'    => (int) $room['id'],
                'question_ids'    => json_encode(array_values($questionIds)),
                'started_at'      => $nowSql,
                'expires_at'      => date('Y-m-d H:i:s', strtotime($nowSql) + $duration),
                'total_questions' => count($questionIds),
                'status'          => 'in_progress',
                'ip_address'      => mb_substr(client_ip(), 0, 45),
                'user_agent'      => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at'      => $nowSql,
            ]);
            Database::insert('quiz_room_participants', [
                'room_id'   => (int) $room['id'],
                'user_id'   => Auth::id(),
                'attempt_id' => $id,
                'joined_at' => $nowSql,
                'status'    => 'joined',
            ]);
            return $id;
        });
        Audit::log(Auth::id(), 'quiz_started', 'quiz_attempt', $attemptId, 'Room ' . $room['code']);
        return redirect('quiz/attempt/' . $attemptId);
    }

    public function attempt(string $id): string
    {
        $attempt = $this->findAttempt((int) $id);
        if (!$attempt) {
            flash('error', 'Quiz attempt not found.');
            return redirect('quiz');
        }
        if ($attempt['status'] !== 'in_progress') {
            return $this->resultsView($attempt);
        }
        if (strtotime((string) $attempt['expires_at']) + 30 < time()) {
            $attempt = $this->finalise($attempt);
            return $this->resultsView($attempt);
        }
        $questions = $this->questionsFor($attempt);
        $answers = [];
        foreach (Database::fetchAll('SELECT question_id, selected_option FROM quiz_answers WHERE attempt_id = ?', [(int) $attempt['id']]) as $row) {
            $answers[(int) $row['question_id']] = (string) $row['selected_option'];
        }
        return $this->view('quiz/attempt', [
            'title'     => 'Quiz in progress',
            'attempt'   => $attempt,
            'questions' => $questions,
            'answers'   => $answers,
            'layout'    => 'public',
        ]);
    }

    public function answer(): string
    {
        $this->acceptJsonBody();
        $attemptId = (int) $this->post('attempt_id', 0);
        $questionId = (int) $this->post('question_id', 0);
        $option = strtoupper((string) $this->post('option', ''));
        $attempt = $this->findAttempt($attemptId);
        if (!$attempt || $attempt['status'] !== 'in_progress') {
            return $this->json(['ok' => false, 'error' => 'attempt_closed'], 409);
        }
        if (strtotime((string) $attempt['expires_at']) + 30 < time()) {
            $this->finalise($attempt);
            return $this->json(['ok' => false, 'error' => 'expired'], 409);
        }
        if (!in_array($option, ['A', 'B', 'C', 'D', ''], true)) {
            return $this->json(['ok' => false, 'error' => 'invalid_option'], 422);
        }
        $question = Database::fetch('SELECT id, correct_option FROM quiz_questions WHERE id = ?', [$questionId]);
        if (!$question) {
            return $this->json(['ok' => false, 'error' => 'unknown_question'], 404);
        }
        $existing = Database::value('SELECT id FROM quiz_answers WHERE attempt_id = ? AND question_id = ?', [$attemptId, $questionId]);
        $payload = [
            'attempt_id'      => $attemptId,
            'question_id'     => $questionId,
            'selected_option' => $option === '' ? null : $option,
            'is_correct'      => $option !== '' && $option === strtoupper((string) $question['correct_option']) ? 1 : 0,
            'answered_at'     => now(),
        ];
        if ($existing) {
            Database::update('quiz_answers', $payload, 'id = ?', [(int) $existing]);
        } else {
            Database::insert('quiz_answers', $payload);
        }
        $answered = (int) Database::value('SELECT COUNT(*) FROM quiz_answers WHERE attempt_id = ?', [$attemptId]);
        return $this->json(['ok' => true, 'answered' => $answered]);
    }

    public function event(): string
    {
        $this->acceptJsonBody();
        $attemptId = (int) $this->post('attempt_id', 0);
        $type = substr(preg_replace('/[^a-z_]/', '', strtolower((string) $this->post('type', 'unknown'))) ?? 'unknown', 0, 40);
        $attempt = $this->findAttempt($attemptId);
        if (!$attempt || $attempt['status'] !== 'in_progress') {
            return $this->json(['ok' => false], 409);
        }
        Database::insert('quiz_events', [
            'attempt_id' => $attemptId,
            'event_type' => $type,
            'details'    => mb_substr((string) $this->post('details', ''), 0, 500),
            'created_at' => now(),
        ]);
        if (in_array($type, ['focus_lost', 'visibility_hidden'], true)) {
            Database::run('UPDATE quiz_attempts SET focus_loss_count = focus_loss_count + 1 WHERE id = ?', [$attemptId]);
        }
        return $this->json(['ok' => true]);
    }

    public function submit(): string
    {
        $attemptId = (int) $this->post('attempt_id', 0);
        $attempt = $this->findAttempt($attemptId);
        if (!$attempt) {
            flash('error', 'Quiz attempt not found.');
            return redirect('quiz');
        }
        if ($attempt['status'] !== 'in_progress') {
            return $this->resultsView($attempt);
        }
        Database::insert('quiz_events', [
            'attempt_id' => $attemptId,
            'event_type' => 'submitted',
            'details'    => 'Submitted from browser at ' . now(),
            'created_at' => now(),
        ]);
        $attempt = $this->finalise($attempt);
        return $this->resultsView($attempt);
    }

    /** Merge a JSON request body into $_POST so JSON clients work. */
    private function acceptJsonBody(): void
    {
        if (!str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
            return;
        }
        $decoded = json_decode((string) file_get_contents('php://input'), true);
        if (is_array($decoded)) {
            $_POST = array_merge($_POST, $decoded);
        }
    }

    private function findAttempt(int $id): ?array
    {
        $attempt = Database::fetch('SELECT * FROM quiz_attempts WHERE id = ? AND user_id = ?', [$id, Auth::id()]);
        if (!$attempt) {
            return null;
        }
        if ($attempt['quiz_room_id']) {
            $room = Database::fetch('SELECT * FROM quiz_rooms WHERE id = ?', [(int) $attempt['quiz_room_id']]);
            if ($room) {
                $attempt['room_name'] = $room['name'];
                $attempt['room_code'] = $room['code'];
            }
        }
        return $attempt;
    }

    private function questionsFor(array $attempt): array
    {
        $ids = json_decode((string) ($attempt['question_ids'] ?? '[]'), true);
        if (!is_array($ids) || $ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            'SELECT id, question, option_a, option_b, option_c, option_d, marks FROM quiz_questions WHERE id IN (' . $placeholders . ')',
            array_map('intval', $ids)
        );
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[(int) $id])) {
                $ordered[] = $byId[(int) $id];
            }
        }
        return $ordered;
    }

    private function finalise(array $attempt): array
    {
        $rows = Database::fetchAll(
            'SELECT q.marks, q.correct_option, a.selected_option
             FROM quiz_answers a INNER JOIN quiz_questions q ON q.id = a.question_id
             WHERE a.attempt_id = ?',
            [(int) $attempt['id']]
        );
        $correct = 0;
        $wrong = 0;
        $score = 0;
        foreach ($rows as $row) {
            if ($row['selected_option'] === null || $row['selected_option'] === '') {
                continue;
            }
            if (strtoupper((string) $row['selected_option']) === strtoupper((string) $row['correct_option'])) {
                $correct++;
                $score += (int) $row['marks'];
            } else {
                $wrong++;
            }
        }
        $submittedAt = now();
        $expired = strtotime($submittedAt) > strtotime((string) $attempt['expires_at']);
        Database::update('quiz_attempts', [
            'submitted_at'     => $submittedAt,
            'duration_seconds' => max(0, strtotime($submittedAt) - strtotime((string) $attempt['started_at'])),
            'attempted'        => $correct + $wrong,
            'correct'          => $correct,
            'wrong'            => $wrong,
            'score'            => $score,
            'status'           => $expired ? 'expired' : 'submitted',
        ], 'id = ?', [(int) $attempt['id']]);

        if (!empty($attempt['quiz_room_id'])) {
            Database::update('quiz_room_participants', ['status' => 'completed'], 'attempt_id = ?', [(int) $attempt['id']]);
        }
        Audit::log(Auth::id(), 'quiz_submitted', 'quiz_attempt', (int) $attempt['id'], 'Score ' . $score);
        return Database::fetch('SELECT * FROM quiz_attempts WHERE id = ?', [(int) $attempt['id']]) ?? $attempt;
    }

    private function resultsView(array $attempt): string
    {
        $answers = Database::fetchAll(
            'SELECT a.*, q.question, q.correct_option, q.explanation FROM quiz_answers a
             INNER JOIN quiz_questions q ON q.id = a.question_id WHERE a.attempt_id = ?',
            [(int) $attempt['id']]
        );
        return $this->view('quiz/result', [
            'title'   => 'Quiz result',
            'attempt' => $attempt,
            'answers' => $answers,
        ]);
    }
}
