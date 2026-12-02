<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Settings;

final class AdminContentController extends Controller
{
    private const BLOCKS = [
        'hero_eyebrow' => ['Home — hero eyebrow', 'Students First. Nation Always.'],
        'hero_title' => ['Home — hero heading', 'One union. Every campus. A stronger India.'],
        'hero_text' => ['Home — hero paragraph', 'AISU4India brings students from every state, district and institution into one accountable national organisation — with real programmes, real representation and real support.'],
        'about_intro' => ['About — introduction', 'The All India Students Union is a national student organisation built on transparency, merit and service. We work through state, district, mandal and institutional committees to represent students honestly.'],
        'mission' => ['About — mission', 'To protect student rights, widen access to opportunity, and hold institutions accountable through lawful, documented and constructive engagement.'],
        'vision' => ['About — vision', 'A generation of students who lead with integrity, compete on merit, and build institutions that serve the country.'],
        'initiatives_intro' => ['Initiatives — introduction', 'Our programmes connect students to practical experience, mentorship and national recognition.'],
        'complaints_intro' => ['Complaints — confidentiality note', 'Every complaint is handled confidentially. Anonymous complaints are accepted; add an e-mail if you want status updates.'],
        'join_note' => ['Join — note about fees', 'Membership fees are collected at the state office or through the official payment link shared after approval. No payment is collected on this website.'],
    ];

    public function index(): string
    {
        $values = [];
        foreach (self::BLOCKS as $key => $meta) {
            $values[$key] = content($key, $meta[1]);
        }
        return $this->admin('content/index', [
            'title'  => 'Website Content',
            'blocks' => self::BLOCKS,
            'values' => $values,
        ]);
    }

    public function save(): string
    {
        $saved = 0;
        foreach (self::BLOCKS as $key => $meta) {
            if (!array_key_exists($key, $_POST)) {
                continue;
            }
            Settings::set('content.' . $key, trim((string) $_POST[$key]));
            $saved++;
        }
        Audit::log(Auth::id(), 'content_updated', 'system_settings', null, $saved . ' content blocks changed');
        flash('success', 'Website content updated.');
        return redirect('admin/content');
    }
}
