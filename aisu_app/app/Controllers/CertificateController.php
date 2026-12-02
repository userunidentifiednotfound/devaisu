<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Pdf;
use Aisu\Core\Validator;

final class CertificateController extends Controller
{
    public function verifyForm(): string
    {
        return $this->view('certificates/verify', [
            'title'    => 'Certificate Verification',
            'errors'   => $this->takeErrors(),
            'result'   => null,
            'query'    => '',
        ]);
    }

    public function verify(): string
    {
        $query = strtoupper(trim((string) $this->post('query', '')));
        if ($query === '') {
            return $this->failed(['query' => 'Enter a certificate number or verification code.'], 'verify');
        }
        if (Validator::length($query, 6, 40, 'Certificate number')) {
            return $this->failed(['query' => 'Certificate numbers are between 6 and 40 characters.'], 'verify');
        }
        $certificate = Database::fetch(
            'SELECT * FROM certificates WHERE certificate_no = ? OR verification_code = ? LIMIT 1',
            [$query, $query]
        );
        return $this->view('certificates/verify', [
            'title'  => 'Certificate Verification',
            'errors' => [],
            'result' => $certificate,
            'query'  => $query,
        ]);
    }

    public function download(string $certificateNo): string
    {
        $certificate = Database::fetch('SELECT * FROM certificates WHERE certificate_no = ?', [strtoupper($certificateNo)]);
        if (!$certificate) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Certificate not found']);
        }
        if ($certificate['status'] !== 'issued') {
            http_response_code(403);
            return $this->view('errors/403', ['title' => 'Certificate revoked']);
        }
        Pdf::output($this->certificateHtml($certificate), $certificate['certificate_no'] . '.pdf', true, [
            'orientation' => 'landscape',
        ]);
        return '';
    }

    public function certificateHtml(array $certificate): string
    {
        $template = null;
        if (!empty($certificate['template_id'])) {
            $template = Database::fetch('SELECT * FROM certificate_templates WHERE id = ?', [(int) $certificate['template_id']]);
        }
        if (!$template) {
            $template = Database::fetch('SELECT * FROM certificate_templates WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
        }
        $placeholders = [
            '{{ParticipantName}}' => (string) $certificate['recipient_name'],
            '{{ProgramName}}'     => (string) $certificate['program_name'],
            '{{CertificateNo}}'   => (string) $certificate['certificate_no'],
            '{{IssueDate}}'       => fmt_date((string) $certificate['issue_date'], 'd F Y'),
            '{{CertificateType}}' => (string) $certificate['certificate_type'],
        ];
        $body = $template
            ? strtr((string) $template['body_html'], $placeholders)
            : $this->defaultBody($certificate, $placeholders);

        $verifyUrl = url('verify');
        $org = e((string) setting('site.name', 'All India Students Union'));
        $verifyCode = e((string) $certificate['verification_code']);
        $logo = $this->logoDataUri();
        $logoHtml = $logo !== null ? '<img class="logo" src="' . $logo . '" alt="">' : '';

        return '<!doctype html><html><head><meta charset="utf-8"><style>
            @page { size: 297mm 210mm; margin: 0; }
            html, body { margin:0; padding:0; }
            body { font-family: "DejaVu Serif", Georgia, serif; color:#202D4C; }
            /* One A4 landscape page, fixed height; overflow is clipped, never paginated. */
            .sheet { width: 291mm; height: 170mm; margin: 0 auto; padding: 8mm 14mm; box-sizing: border-box; position: relative;
                     background:#FFFDFC; border: 8px solid #202D4C; overflow: hidden;
                     page-break-after: avoid; page-break-inside: avoid; }
            .inner { border: 2px solid #F47716; height: 100%; padding: 7mm 10mm; box-sizing: border-box; position: relative; }
            .logo { display:block; height: 18mm; max-width: 60mm; margin: 0 auto 1.5mm; }
            .org { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; letter-spacing: 3px; text-transform: uppercase; color:#A64B12; }
            .org-name { font-size: 19pt; font-weight: bold; letter-spacing: 1px; margin: 1.5mm 0 0; color:#202D4C; }
            .rule { height: 3px; background:#F47716; width: 50mm; margin: 3mm auto; }
            .cert-title { font-family: "DejaVu Sans", sans-serif; font-size: 22pt; letter-spacing: 5px; margin: 5mm 0 1.5mm; color:#202D4C; }
            .presented { font-size: 10.5pt; color:#667085; letter-spacing: 1px; }
            .name { font-size: 26pt; font-weight: bold; color:#A64B12; margin: 2mm 0; }
            .line { border-bottom: 1px solid #E7E9EF; width: 110mm; margin: 0 auto; }
            .body-text { font-size: 11pt; line-height: 1.65; margin: 4mm 14mm 0; max-height: 34mm; overflow: hidden; }
            .meta { position:absolute; bottom: 9mm; left: 10mm; right: 10mm; font-family:"DejaVu Sans",sans-serif;
                    font-size: 7.5pt; color:#667085; }
            .sig { text-align:right; font-size: 10pt; }
            .sig .line2 { border-top: 1px solid #202D4C; width: 60mm; margin-left:auto; padding-top: 2mm; }
            .code { text-align:left; }
            .watermark { position:absolute; top: 42%; left: 0; right: 0; text-align:center; font-size: 80pt;
                         color: #FFF1E6; font-family: "DejaVu Sans", sans-serif; z-index: 0; }
            .content { position: relative; z-index: 1; }
            </style></head><body><div class="sheet"><div class="inner"><div class="watermark">AISU</div>
            <div class="content" style="text-align:center">
            ' . $logoHtml . '
            <div class="org">' . $org . '</div>
            <div class="org-name">ALL INDIA STUDENTS UNION</div>
            <div class="rule"></div>
            <div class="cert-title">' . strtoupper(e((string) $certificate['certificate_type'])) . ' CERTIFICATE</div>
            <div class="presented">This certificate is proudly presented to</div>
            <div class="name">' . e((string) $certificate['recipient_name']) . '</div>
            <div class="line"></div>
            <div class="body-text">' . $body . '</div>
            </div>
            <div class="meta">
              <table style="width:100%;border:0"><tr>
                <td class="code">Certificate No: <strong>' . e((string) $certificate['certificate_no']) . '</strong><br>
                Verify at ' . e($verifyUrl) . ' using code <strong>' . $verifyCode . '</strong></td>
                <td class="sig"><div class="line2">' . e((string) setting('certificate.signatory', 'National President, AISU')) . '<br>
                <span style="color:#667085">' . e((string) setting('certificate.signatory_title', 'President')) . '</span></div></td>
              </tr></table>
            </div>
            </div></div></body></html>';
    }

    /** Embed the uploaded logo as a data URI so Dompdf does not need remote/file access. */
    private function logoDataUri(): ?string
    {
        $path = (string) setting('site.logo_path', '');
        if ($path === '') {
            return null;
        }
        $file = str_starts_with($path, 'uploads/')
            ? public_path(ltrim($path, '/'))
            : public_path('uploads/' . ltrim($path, '/'));
        if (!is_file($file) || filesize($file) > 3145728) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
    }

    private function defaultBody(array $certificate, array $placeholders): string
    {
        $type = strtolower((string) $certificate['certificate_type']);
        $program = e((string) $certificate['program_name']);
        $date = e($placeholders['{{IssueDate}}']);
        if (str_contains($type, 'winner') || str_contains($type, 'merit')) {
            return 'in recognition of outstanding achievement in <strong>' . $program . '</strong> held on ' . $date . '.';
        }
        if (str_contains($type, 'completion')) {
            return 'for the successful completion of <strong>' . $program . '</strong> on ' . $date . '.';
        }
        return 'for participation in <strong>' . $program . '</strong> on ' . $date . '.';
    }
}
