<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Paginator;

final class AdminQuizController extends Controller
{
    public function attempts(): string
    {
        $where = ['1 = 1'];
        $params = [];
        $room = $this->int('room');
        if ($room > 0) {
            $where[] = 'a.quiz_room_id = ?';
            $params[] = $room;
        }
        $status = (string) ($_GET['status'] ?? '');
        if (in_array($status, ['in_progress', 'submitted', 'expired'], true)) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);
        $pager = Paginator::make(
            'SELECT COUNT(*) FROM quiz_attempts a WHERE ' . $whereSql,
            'SELECT a.*, u.name AS user_name, r.name AS room_name FROM quiz_attempts a
             LEFT JOIN users u ON u.id = a.user_id LEFT JOIN quiz_rooms r ON r.id = a.quiz_room_id
             WHERE ' . $whereSql . ' ORDER BY a.id DESC',
            $params,
            $this->page(),
            20
        );
        return $this->admin('quiz/attempts', [
            'title'  => 'Quiz Attempts',
            'pager'  => $pager,
            'rooms'  => Database::fetchAll('SELECT id, name, code FROM quiz_rooms ORDER BY id DESC'),
            'room'   => $room,
            'status' => $status,
        ]);
    }

    public function show(string $id): string
    {
        $attempt = Database::fetch(
            'SELECT a.*, u.name AS user_name, u.email AS user_email, r.name AS room_name, r.code AS room_code
             FROM quiz_attempts a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN quiz_rooms r ON r.id = a.quiz_room_id
             WHERE a.id = ?',
            [(int) $id]
        );
        if (!$attempt) {
            flash('error', 'Attempt not found.');
            return redirect('admin/quiz/attempts');
        }
        $answers = Database::fetchAll(
            'SELECT a.*, q.question, q.correct_option, q.marks FROM quiz_answers a
             INNER JOIN quiz_questions q ON q.id = a.question_id WHERE a.attempt_id = ? ORDER BY a.id ASC',
            [(int) $attempt['id']]
        );
        $events = Database::fetchAll('SELECT * FROM quiz_events WHERE attempt_id = ? ORDER BY id ASC', [(int) $attempt['id']]);
        return $this->admin('quiz/show', [
            'title'   => 'Quiz attempt #' . $attempt['id'],
            'attempt' => $attempt,
            'answers' => $answers,
            'events'  => $events,
        ]);
    }
}
