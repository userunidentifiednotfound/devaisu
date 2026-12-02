<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Mailer;
use Aisu\Core\Validator;

final class AdminNewsletterController extends Controller
{
    public function compose(): string
    {
        $count = (int) Database::value(
            "SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'"
        );
        return $this->admin('newsletter/compose', [
            'title'          => 'Send update to subscribers',
            'subscriberCount' => $count,
            'errors'         => $this->takeErrors(),
        ]);
    }

    public function send(): string
    {
        $subject = (string) $this->post('subject', '');
        $body = (string) $this->post('body', '');
        $errors = [];
        if (Validator::required($subject)) {
            $errors['subject'] = 'Subject is required.';
        }
        if (Validator::required($body)) {
            $errors['body'] = 'Message body is required.';
        } elseif (strlen($body) < 10) {
            $errors['body'] = 'Message must be at least 10 characters.';
        }
        if ($errors) {
            return $this->failed($errors, 'admin/newsletter/send');
        }

        $rows = Database::fetchAll(
            "SELECT email FROM newsletter_subscribers WHERE status = 'subscribed'"
        );
        $sent = 0;
        $failed = 0;
        foreach ($rows as $row) {
            $email = (string) ($row['email'] ?? '');
            if ($email === '') {
                continue;
            }
            $ok = Mailer::send(
                $email,
                $subject,
                Mailer::wrap(nl2br(e($body)), $subject)
            );
            if ($ok) {
                $sent++;
            } else {
                $failed++;
            }
        }

        Audit::log(Auth::id(), 'newsletter_broadcast', 'subscribers', null, $subject . ' — sent ' . $sent);
        flash('success', 'Broadcast sent to ' . $sent . ' subscriber(s)' . ($failed ? ' (' . $failed . ' failed).' : '.'));
        return redirect('admin/newsletter/send');
    }
}
