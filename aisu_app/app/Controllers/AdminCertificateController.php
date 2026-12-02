<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\IdGenerator;
use Aisu\Core\Mailer;
use Aisu\Core\Pdf;
use Aisu\Core\Validator;

final class AdminCertificateController extends Controller
{
    private const TYPES = ['Participation', 'Merit', 'Winner', 'Completion', 'Appreciation'];

    public function issueForm(): string
    {
        return $this->admin('certificates/issue', [
            'title'     => 'Issue Certificate',
            'templates' => Database::fetchAll('SELECT id, name FROM certificate_templates WHERE is_active = 1 ORDER BY name'),
            'types'     => self::TYPES,
            'errors'    => $this->takeErrors(),
        ]);
    }

    public function issue(): string
    {
        $data = [
            'recipient_name'  => (string) $this->post('recipient_name', ''),
            'recipient_email' => strtolower((string) $this->post('recipient_email', '')),
            'certificate_type' => (string) $this->post('certificate_type', 'Participation'),
            'program_name'    => (string) $this->post('program_name', ''),
            'program_code'    => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->post('program_code', 'GEN')) ?: 'GEN'),
            'issue_date'      => (string) $this->post('issue_date', date('Y-m-d')),
            'template_id'     => $this->int('template_id') ?: null,
            'valid_until'     => (string) $this->post('valid_until', ''),
        ];
        $errors = array_filter([
            'recipient_name' => Validator::required($data['recipient_name']),
            'recipient_email' => $data['recipient_email'] === '' ? null : Validator::email($data['recipient_email']),
            'certificate_type' => Validator::in($data['certificate_type'], self::TYPES),
            'program_name'   => Validator::required($data['program_name']),
            'issue_date'     => Validator::date($data['issue_date']) ?: ($data['issue_date'] === '' ? 'Issue date is required.' : null),
        ]);
        if ($errors) {
            return $this->failed($errors, 'admin/certificates/issue');
        }

        $certificateNo = IdGenerator::certificate($data['program_code']);
        $verificationCode = strtoupper(substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, 10));
        $id = Database::insert('certificates', [
            'certificate_no'   => $certificateNo,
            'certificate_type' => $data['certificate_type'],
            'program_name'     => $data['program_name'],
            'program_code'     => $data['program_code'],
            'recipient_name'   => $data['recipient_name'],
            'recipient_email'  => $data['recipient_email'] ?: null,
            'issue_date'       => date('Y-m-d', strtotime($data['issue_date'])),
            'valid_until'      => $data['valid_until'] !== '' ? date('Y-m-d', strtotime($data['valid_until'])) : null,
            'template_id'      => $data['template_id'],
            'status'           => 'issued',
            'verification_code' => $verificationCode,
            'issued_by'        => Auth::id(),
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
        Database::insert('certificate_generation_logs', [
            'certificate_id' => $id,
            'total'          => 1,
            'generated_by'   => Auth::id(),
            'status'         => 'completed',
            'notes'          => 'Issued from admin panel',
            'created_at'     => now(),
        ]);

        if (!empty($_POST['send_email']) && $data['recipient_email']) {
            Mailer::sendTemplate('certificate_issued', $data['recipient_email'], [
                'Name'        => $data['recipient_name'],
                'Programme'   => $data['program_name'],
                'CertificateNo' => $certificateNo,
                'Link'        => url('certificates/' . $certificateNo . '/download'),
                'Verify'      => url('verify'),
            ], 'Your certificate — ' . $certificateNo, '<p>Dear {{Name}},</p><p>Your certificate for <strong>{{Programme}}</strong> has been issued. Certificate number: <strong>{{CertificateNo}}</strong>.</p><p><a href="{{Link}}">Download the certificate</a> — verify any time at {{Verify}}.</p>');
        }

        Audit::log(Auth::id(), 'certificate_issued', 'certificate', $id, $certificateNo);
        flash('success', 'Certificate ' . $certificateNo . ' issued.');
        return redirect('admin/certificates');
    }

    public function revoke(string $id): string
    {
        $certificate = Database::fetch('SELECT * FROM certificates WHERE id = ?', [(int) $id]);
        if (!$certificate) {
            flash('error', 'Certificate not found.');
            return redirect('admin/certificates');
        }
        $reason = trim((string) $this->post('reason', ''));
        Database::update('certificates', [
            'status'     => 'revoked',
            'updated_at' => now(),
        ], 'id = ?', [(int) $id]);
        Audit::log(Auth::id(), 'certificate_revoked', 'certificate', (int) $id, $reason);
        flash('success', 'Certificate revoked. Verification now reports it as revoked.');
        return redirect('admin/certificates');
    }

    public function pdf(string $id): string
    {
        $certificate = Database::fetch('SELECT * FROM certificates WHERE id = ?', [(int) $id]);
        if (!$certificate) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Certificate not found']);
        }
        $html = (new CertificateController())->certificateHtml($certificate);
        Pdf::output($html, $certificate['certificate_no'] . '.pdf', true, ['orientation' => 'landscape']);
        return '';
    }
}
