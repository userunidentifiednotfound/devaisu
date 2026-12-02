<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Mailer;
use Aisu\Core\Validator;

final class ContactController extends Controller
{
    public function index(): string
    {
        return $this->view('contact/index', [
            'title'  => 'Contact Us',
            'errors' => $this->takeErrors(),
        ]);
    }

    public function store(): string
    {
        $data = [
            'name'    => (string) $this->post('name', ''),
            'email'   => strtolower((string) $this->post('email', '')),
            'mobile'  => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'subject' => (string) $this->post('subject', ''),
            'message' => (string) $this->post('message', ''),
        ];
        $errors = array_filter([
            'name'    => Validator::required($data['name']) ?: Validator::length($data['name'], 2, 150, 'Name'),
            'email'   => Validator::email($data['email']),
            'mobile'  => $data['mobile'] === '' ? null : Validator::mobile($data['mobile']),
            'subject' => Validator::required($data['subject']),
            'message' => Validator::required($data['message']) ?: Validator::length($data['message'], 10, 5000, 'Message'),
        ]);
        if ($errors) {
            return $this->failed($errors, 'contact');
        }
        Database::insert('contact_messages', array_merge($data, [
            'status'     => 'new',
            'ip_address' => mb_substr(client_ip(), 0, 45),
            'created_at' => now(),
        ]));
        Mailer::send(
            (string) setting('site.email', 'info@aisu4india.org'),
            'Website enquiry: ' . $data['subject'],
            '<p><strong>' . e($data['name']) . '</strong> (' . e($data['email']) . ', ' . e($data['mobile']) . ') wrote:</p><p>' . nl2br(e($data['message'])) . '</p>'
        );
        clear_old();
        flash('success', 'Thank you — your message has reached the national office.');
        return redirect('contact');
    }

    public function subscribe(): string
    {
        $email = strtolower(trim((string) $this->post('email', '')));
        if (Validator::email($email)) {
            flash('error', 'Enter a valid e-mail address to subscribe.');
            return redirect('contact');
        }
        $exists = Database::value('SELECT id FROM newsletter_subscribers WHERE email = ?', [$email]);
        if (!$exists) {
            Database::insert('newsletter_subscribers', [
                'email'      => $email,
                'status'     => 'subscribed',
                'created_at' => now(),
            ]);
        }
        flash('success', 'You are subscribed to AISU updates.');
        return redirect('contact');
    }
}
