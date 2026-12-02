<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Mailer;
use Aisu\Core\Pdf;

final class AdminMembershipController extends Controller
{
    public function renew(string $id): string
    {
        $membership = Database::fetch('SELECT * FROM primary_memberships WHERE id = ?', [(int) $id]);
        if (!$membership) {
            flash('error', 'Membership not found.');
            return redirect('admin/primary-members');
        }
        $years = max(1, (int) setting('membership.validity_years', 3));
        $base = max(strtotime((string) $membership['valid_until']), strtotime(date('Y-m-d')));
        $validFrom = date('Y-m-d');
        $validUntil = date('Y-m-d', strtotime('+' . $years . ' years', $base));
        $fee = (float) setting('membership.primary_fee', 100);

        Database::transaction(function () use ($membership, $validFrom, $validUntil, $fee): void {
            Database::update('primary_memberships', [
                'valid_from'   => $validFrom,
                'valid_until'  => $validUntil,
                'status'       => 'active',
                'renewal_count' => (int) $membership['renewal_count'] + 1,
                'updated_at'   => now(),
            ], 'id = ?', [(int) $membership['id']]);
            Database::insert('membership_renewals', [
                'membership_type' => 'primary',
                'membership_id'   => (int) $membership['id'],
                'membership_no'   => $membership['membership_no'],
                'renewed_on'      => date('Y-m-d'),
                'valid_from'      => $validFrom,
                'valid_until'     => $validUntil,
                'fee_amount'      => $fee,
                'status'          => 'completed',
                'processed_by'    => Auth::id(),
                'created_at'      => now(),
            ]);
        });

        Mailer::sendTemplate('membership_renewed', (string) $membership['email'], [
            'Name'         => $membership['full_name'],
            'MembershipNo' => $membership['membership_no'],
            'ValidUntil'   => fmt_date($validUntil, 'd F Y'),
        ], 'Membership renewed — ' . $membership['membership_no'], '<p>Dear {{Name}},</p><p>Your AISU membership <strong>{{MembershipNo}}</strong> has been renewed and is valid until <strong>{{ValidUntil}}</strong>.</p>');

        Audit::log(Auth::id(), 'membership_renewed', 'primary_membership', (int) $membership['id'], 'Until ' . $validUntil);
        flash('success', 'Membership renewed until ' . fmt_date($validUntil) . '.');
        return redirect('admin/primary-members');
    }

    public function card(string $id): string
    {
        $membership = Database::fetch(
            'SELECT m.*, s.name AS state_name FROM primary_memberships m LEFT JOIN states s ON s.id = m.state_id WHERE m.id = ?',
            [(int) $id]
        );
        if (!$membership) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Membership not found']);
        }
        $org = e((string) setting('site.name', 'All India Students Union'));
        $initial = strtoupper(mb_substr((string) $membership['full_name'], 0, 1));
        $html = '<!doctype html><html><head><meta charset="utf-8"><style>
            @page{margin:0}
            body{font-family:"DejaVu Sans",sans-serif;margin:0;background:#FFFDFC;color:#202D4C}
            .card{width:140mm;height:88mm;margin:8mm auto;border-radius:6mm;overflow:hidden;border:1px solid #E7E9EF}
            .top{background:#202D4C;color:#fff;padding:7mm 8mm}
            .top .org{font-size:9pt;letter-spacing:2px;text-transform:uppercase;color:#F47716}
            .top .name{font-size:16pt;font-weight:bold}
            .body{display:flex;padding:6mm 8mm;gap:6mm}
            .avatar{width:26mm;height:26mm;border-radius:50%;background:#FFF1E6;color:#A64B12;font-size:22pt;
                    text-align:center;line-height:26mm;font-weight:bold}
            .meta{font-size:9pt;line-height:1.7}
            .meta strong{display:inline-block;width:34mm;color:#667085;font-weight:normal}
            .no{font-family:monospace;font-size:11pt;color:#A64B12}
            .foot{background:#FFF1E6;font-size:7.5pt;color:#667085;padding:3mm 8mm;margin-top:2mm}
            </style></head><body><div class="card">
            <div class="top"><div class="org">' . $org . '</div><div class="name">' . e((string) $membership['full_name']) . '</div></div>
            <div class="body"><div class="avatar">' . $initial . '</div>
            <div class="meta">
              <div><strong>Membership No.</strong><span class="no">' . e((string) $membership['membership_no']) . '</span></div>
              <div><strong>State</strong>' . e((string) ($membership['state_name'] ?? '—')) . '</div>
              <div><strong>Valid Until</strong>' . e(fmt_date((string) $membership['valid_until'])) . '</div>
              <div><strong>Status</strong>' . e(ucfirst((string) $membership['status'])) . '</div>
            </div></div>
            <div class="foot">This card is the property of ' . $org . '. Verify at the national office or through the member portal.</div>
            </div></body></html>';
        Pdf::output($html, 'AISU-Membership-' . $membership['membership_no'] . '.pdf', true, ['orientation' => 'landscape']);
        return '';
    }
}
