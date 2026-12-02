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

final class ComplaintController extends Controller
{
    public const CATEGORIES = [
        'academic' => 'Academic or examination issue',
        'ragging' => 'Ragging or harassment',
        'discrimination' => 'Discrimination',
        'fee' => 'Fee or scholarship issue',
        'facility' => 'Campus facility',
        'administration' => 'Institutional administration',
        'other' => 'Other',
    ];

    public function index(): string
    {
        return $this->view('complaints/index', [
            'title'      => 'File a Complaint',
            'categories' => self::CATEGORIES,
            'states'     => Database::fetchAll('SELECT id, name FROM states WHERE is_active = 1 ORDER BY name'),
            'errors'     => $this->takeErrors(),
        ]);
    }

    public function store(): string
    {
        $anonymous = !empty($_POST['is_anonymous']);
        $data = [
            'category'    => (string) $this->post('category', ''),
            'subject'     => (string) $this->post('subject', ''),
            'description' => (string) $this->post('description', ''),
            'is_anonymous' => $anonymous ? 1 : 0,
            'complainant_name'  => $anonymous ? null : (string) $this->post('name', ''),
            'complainant_email' => $anonymous ? null : strtolower((string) $this->post('email', '')),
            'complainant_mobile' => $anonymous ? null : (preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? ''),
            'state_id'    => $this->int('state_id') ?: null,
            'institution_name' => (string) $this->post('institution_name', ''),
            'priority'    => (string) $this->post('priority', 'normal'),
        ];
        $errors = array_filter([
            'category'    => Validator::in($data['category'], array_keys(self::CATEGORIES)),
            'subject'     => Validator::required($data['subject']) ?: Validator::length($data['subject'], 5, 190, 'Subject'),
            'description' => Validator::required($data['description']) ?: Validator::length($data['description'], 30, 5000, 'Description'),
            'name'        => $anonymous ? null : Validator::required($data['complainant_name']),
            'email'       => $anonymous ? null : Validator::email($data['complainant_email']),
            'mobile'      => $anonymous || $data['complainant_mobile'] === '' ? null : Validator::mobile($data['complainant_mobile']),
        ]);
        $file = $this->file('attachment');
        $attachment = null;
        if ($file !== null) {
            $result = Upload::storePrivate($file, 'complaints', ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
            if ($result['ok']) {
                $attachment = $result['path'];
            } else {
                $errors['attachment'] = $result['error'];
            }
        }
        if (empty($_POST['declaration'])) {
            $errors['declaration'] = 'Please confirm the information is accurate.';
        }
        if ($errors) {
            return $this->failed($errors, 'complaints');
        }

        $reference = IdGenerator::reference('AISU', 6);
        $id = Database::insert('complaints', array_merge($data, [
            'reference_no'   => $reference,
            'attachment_path' => $attachment,
            'status'         => 'open',
            'ip_address'     => mb_substr(client_ip(), 0, 45),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]));

        if (!$anonymous && $data['complainant_email']) {
            Mailer::sendTemplate('complaint_received', $data['complainant_email'], [
                'Name'      => $data['complainant_name'],
                'Reference' => $reference,
                'Subject'   => $data['subject'],
                'Link'      => url('complaints/track'),
            ], 'Complaint registered — ' . $reference, '<p>Dear {{Name}},</p><p>Your complaint <strong>{{Reference}}</strong> has been registered confidentially. Track its status any time with this reference number and your e-mail.</p><p><a href="{{Link}}">Track my complaint</a></p>');
        }
        Audit::log(null, 'complaint_submitted', 'complaint', $id, $reference);
        clear_old();
        return $this->view('complaints/success', [
            'title'     => 'Complaint registered',
            'reference' => $reference,
            'anonymous' => $anonymous,
        ]);
    }

    public function trackForm(): string
    {
        return $this->view('complaints/track', [
            'title'   => 'Track a Complaint',
            'errors'  => $this->takeErrors(),
            'result'  => null,
            'history' => [],
        ]);
    }

    public function track(): string
    {
        $reference = strtoupper(trim((string) $this->post('reference', '')));
        $email = strtolower(trim((string) $this->post('email', '')));
        if ($reference === '' || $email === '') {
            return $this->failed(['reference' => 'Enter both the reference number and your e-mail.'], 'complaints/track');
        }
        $complaint = Database::fetch(
            'SELECT * FROM complaints WHERE reference_no = ? AND LOWER(complainant_email) = ? LIMIT 1',
            [$reference, $email]
        );
        if (!$complaint) {
            return $this->failed(['reference' => 'No complaint found for that reference and e-mail combination.'], 'complaints/track');
        }
        $history = Database::fetchAll(
            'SELECT action_type, note, new_status, created_at FROM complaint_actions WHERE complaint_id = ? AND is_internal = 0 ORDER BY id ASC',
            [(int) $complaint['id']]
        );
        return $this->view('complaints/track', [
            'title'   => 'Track a Complaint',
            'errors'  => [],
            'result'  => $complaint,
            'history' => $history,
        ]);
    }
}
