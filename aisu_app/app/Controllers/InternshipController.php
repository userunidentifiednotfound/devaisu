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

final class InternshipController extends Controller
{
    public function index(): string
    {
        $internships = Database::fetchAll(
            "SELECT i.*, (SELECT COUNT(*) FROM internship_applications a WHERE a.internship_id = i.id) AS applications
             FROM internships i WHERE i.status IN ('open','closed') ORDER BY i.status ASC, i.id DESC"
        );
        return $this->view('internships/index', [
            'title'       => 'Internships',
            'internships' => $internships,
        ]);
    }

    public function show(string $slug): string
    {
        $internship = Database::fetch('SELECT * FROM internships WHERE slug = ?', [$slug]);
        if (!$internship) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Internship not found']);
        }
        return $this->view('internships/show', [
            'title'      => (string) $internship['title'],
            'internship' => $internship,
            'errors'     => $this->takeErrors(),
            'applied'    => isset($_GET['applied']),
        ]);
    }

    public function apply(string $slug): string
    {
        $internship = Database::fetch("SELECT * FROM internships WHERE slug = ? AND status = 'open'", [$slug]);
        if (!$internship) {
            flash('error', 'Applications for this internship are closed.');
            return redirect('internships');
        }
        $data = [
            'full_name'        => (string) $this->post('full_name', ''),
            'email'            => strtolower((string) $this->post('email', '')),
            'mobile'           => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'institution_name' => (string) $this->post('institution_name', ''),
            'course'           => (string) $this->post('course', ''),
            'year_of_study'    => (string) $this->post('year_of_study', ''),
            'statement'        => (string) $this->post('statement', ''),
        ];
        $errors = array_filter([
            'full_name'        => Validator::required($data['full_name']),
            'email'            => Validator::email($data['email']),
            'mobile'           => Validator::mobile($data['mobile']),
            'institution_name' => Validator::required($data['institution_name']),
            'statement'        => Validator::required($data['statement']) ?: Validator::length($data['statement'], 50, 3000, 'Statement of purpose'),
        ]);
        $file = $this->file('resume');
        $resume = null;
        if ($file !== null) {
            $result = Upload::storePrivate($file, 'resumes', ['pdf'], 5242880);
            if ($result['ok']) {
                $resume = $result['path'];
            } else {
                $errors['resume'] = $result['error'];
            }
        } else {
            $errors['resume'] = 'Attach your resume as a PDF.';
        }
        if (Database::value('SELECT id FROM internship_applications WHERE internship_id = ? AND LOWER(email) = ?', [(int) $internship['id'], $data['email']])) {
            $errors['email'] = 'You have already applied for this internship.';
        }
        if ($errors) {
            return $this->failed($errors, 'internships/' . $slug);
        }
        $applicationNo = IdGenerator::next('AISUINT', '', 5);
        $id = Database::insert('internship_applications', array_merge($data, [
            'application_no' => $applicationNo,
            'internship_id'  => (int) $internship['id'],
            'user_id'        => auth_id(),
            'resume_path'    => $resume,
            'status'         => 'submitted',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]));
        Mailer::sendTemplate('internship_received', $data['email'], [
            'Name'          => $data['full_name'],
            'Internship'    => $internship['title'],
            'ApplicationNo' => $applicationNo,
        ], 'Internship application received — ' . $applicationNo, '<p>Dear {{Name}},</p><p>Your application for <strong>{{Internship}}</strong> ({{ApplicationNo}}) has been received. Shortlisted candidates will be contacted by e-mail.</p>');
        Audit::log(auth_id(), 'internship_applied', 'internship_application', $id, $applicationNo);
        clear_old();
        return redirect('internships/' . $slug . '?applied=1');
    }
}
