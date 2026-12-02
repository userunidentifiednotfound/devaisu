<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\IdGenerator;
use Aisu\Core\Mailer;
use Aisu\Core\Razorpay;
use Aisu\Core\Validator;

/**
 * Public events listing and paid registrations through Razorpay.
 *
 * The amount is always recalculated from the event's stored fee on the server, so
 * the browser cannot choose a price. A payment is only marked paid after the
 * Razorpay signature is verified against the key secret.
 */
final class EventController extends Controller
{
    public function index(): string
    {
        $events = Database::fetchAll(
            "SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'paid') AS paid_registrations
             FROM events e WHERE e.status IN ('published','completed') ORDER BY e.start_at DESC LIMIT 40"
        );
        return $this->view('pages/events', [
            'title'         => 'Events',
            'events'        => $events,
            'paymentsReady' => Razorpay::configured(),
        ]);
    }

    public function registerForm(string $slug): string
    {
        $event = $this->openEvent($slug);
        if ($event === null) {
            return redirect('events');
        }
        return $this->view('events/register', [
            'title'         => 'Register — ' . $event['title'],
            'event'         => $event,
            'errors'        => $this->takeErrors(),
            'paymentsReady' => Razorpay::configured(),
            'paid'          => isset($_GET['paid']),
        ]);
    }

    public function register(string $slug): string
    {
        $event = $this->openEvent($slug);
        if ($event === null) {
            return redirect('events');
        }

        $data = [
            'name'        => (string) $this->post('name', ''),
            'email'       => strtolower((string) $this->post('email', '')),
            'mobile'      => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'institution' => (string) $this->post('institution', ''),
        ];
        $errors = array_filter([
            'name'        => Validator::required($data['name']),
            'email'       => Validator::email($data['email']),
            'mobile'      => Validator::mobile($data['mobile']),
            'institution' => Validator::required($data['institution']),
        ]);
        if (!$errors) {
            $duplicate = Database::value(
                "SELECT id FROM event_registrations WHERE event_id = ? AND LOWER(email) = ? AND status IN ('pending','paid')",
                [(int) $event['id'], $data['email']]
            );
            if ($duplicate) {
                $errors['email'] = 'This e-mail is already registered for this event.';
            }
        }
        if (!$errors && !Razorpay::configured()) {
            flash('error', 'Online payment is not available yet. Please contact the national office to register.');
            return redirect('events/' . $slug . '/register');
        }
        if ($errors) {
            return $this->failed($errors, 'events/' . $slug . '/register');
        }

        $amount = round((float) $event['fee'], 2);
        $registrationNo = IdGenerator::next('AISUREG', '', 6);
        $order = Razorpay::createOrder((int) round($amount * 100), $registrationNo, [
            'event_id'    => (int) $event['id'],
            'event_title' => (string) $event['title'],
            'email'       => $data['email'],
        ]);

        $id = Database::insert('event_registrations', array_merge($data, [
            'event_id'            => (int) $event['id'],
            'user_id'             => auth_id(),
            'registration_no'     => $registrationNo,
            'amount'              => $amount,
            'currency'            => Razorpay::currency(),
            'status'              => $order['ok'] ? 'pending' : 'failed',
            'razorpay_order_id'   => $order['ok'] ? (string) ($order['order']['id'] ?? '') ?: null : null,
            'failure_reason'      => $order['ok'] ? null : mb_substr((string) $order['error'], 0, 255),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]));

        Audit::log(
            auth_id(),
            'event_registration_started',
            'event_registration',
            $id,
            $registrationNo . ' · ' . $event['title'] . ' · ' . money($amount)
        );
        clear_old();

        if (!$order['ok']) {
            flash('error', (string) $order['error']);
            return redirect('events/' . $slug . '/register');
        }

        return redirect('events/' . $slug . '/pay/' . $registrationNo);
    }

    public function pay(string $slug, string $registrationNo): string
    {
        $registration = Database::fetch(
            'SELECT r.*, e.title AS event_title, e.slug AS event_slug
             FROM event_registrations r JOIN events e ON e.id = r.event_id
             WHERE r.registration_no = ? AND e.slug = ?',
            [$registrationNo, $slug]
        );
        if (!$registration) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Registration not found']);
        }
        if ($registration['status'] === 'paid') {
            return redirect('events/' . $slug . '/register?paid=1');
        }
        if ($registration['status'] !== 'pending' || !$registration['razorpay_order_id']) {
            flash('error', 'This payment could not be started. Please register again.');
            return redirect('events/' . $slug . '/register');
        }
        if (!Razorpay::configured()) {
            flash('error', 'Online payment is not available yet. Please contact the national office.');
            return redirect('events/' . $slug . '/register');
        }

        return $this->view('events/pay', [
            'title'        => 'Payment — ' . $registration['event_title'],
            'registration' => $registration,
            'keyId'        => Razorpay::keyId(),
            'orderId'      => (string) $registration['razorpay_order_id'],
            'amountPaise'  => (int) round((float) $registration['amount'] * 100),
            'currency'     => (string) ($registration['currency'] ?: 'INR'),
            'siteName'     => (string) setting('site.name', 'AISU4India'),
        ]);
    }

    /** Checkout callback: verify the signature, then mark the registration paid. */
    public function verify(): string
    {
        $orderId = (string) $this->post('razorpay_order_id', '');
        $paymentId = (string) $this->post('razorpay_payment_id', '');
        $signature = (string) $this->post('razorpay_signature', '');

        $registration = Database::fetch(
            'SELECT r.*, e.slug AS event_slug, e.title AS event_title
             FROM event_registrations r JOIN events e ON e.id = r.event_id
             WHERE r.razorpay_order_id = ?',
            [$orderId]
        );
        if (!$registration) {
            return $this->json(['ok' => false, 'message' => 'We could not find this registration.'], 404);
        }
        if ($registration['status'] === 'paid') {
            return $this->json(['ok' => true, 'redirect' => url('events/' . $registration['event_slug'] . '/register?paid=1')]);
        }
        if (!Razorpay::verifyPaymentSignature($orderId, $paymentId, $signature)) {
            Audit::log(auth_id(), 'event_payment_signature_failed', 'event_registration', (int) $registration['id'], (string) $registration['registration_no']);
            return $this->json(['ok' => false, 'message' => 'The payment could not be verified. Please contact the national office.'], 422);
        }

        $gateway = Razorpay::fetchPayment($paymentId);
        $gatewayBody = is_array($gateway['body']) ? $gateway['body'] : [];
        $gatewayStatus = (string) ($gatewayBody['status'] ?? '');
        $expected = (int) round((float) $registration['amount'] * 100);
        $received = (int) ($gatewayBody['amount'] ?? 0);

        if ($gateway['ok'] && $received > 0 && $received !== $expected) {
            Audit::log(auth_id(), 'event_payment_amount_mismatch', 'event_registration', (int) $registration['id'], (string) $registration['registration_no']);
            return $this->json(['ok' => false, 'message' => 'The amount received does not match this registration. Please contact the national office.'], 422);
        }
        if ($gatewayStatus === 'failed') {
            Database::update('event_registrations', [
                'status'         => 'failed',
                'failure_reason' => 'The gateway reported the payment as failed.',
                'updated_at'     => now(),
            ], 'id = ?', [(int) $registration['id']]);
            return $this->json(['ok' => false, 'message' => 'The payment failed. Please try again.'], 422);
        }

        $this->markPaid($registration, $paymentId);
        return $this->json(['ok' => true, 'redirect' => url('events/' . $registration['event_slug'] . '/register?paid=1')]);
    }

    /** Razorpay webhook (not CSRF-protected; authenticated by its signature). */
    public function webhook(): string
    {
        $payload = (string) file_get_contents('php://input');
        $signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? null;
        if (!Razorpay::verifyWebhook($payload, is_string($signature) ? $signature : null)) {
            return $this->json(['ok' => false, 'message' => 'Invalid webhook signature.'], 400);
        }

        $data = json_decode($payload, true);
        $event = is_array($data) ? (string) ($data['event'] ?? '') : '';
        $entity = is_array($data['payload']['payment']['entity'] ?? null) ? $data['payload']['payment']['entity'] : [];
        $orderId = (string) ($entity['order_id'] ?? '');
        $paymentId = (string) ($entity['id'] ?? '');
        $gatewayStatus = (string) ($entity['status'] ?? '');

        if ($orderId === '' || $paymentId === '') {
            return $this->json(['ok' => true, 'ignored' => true]);
        }
        $registration = Database::fetch(
            'SELECT r.*, e.slug AS event_slug, e.title AS event_title FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE r.razorpay_order_id = ?',
            [$orderId]
        );
        if (!$registration) {
            return $this->json(['ok' => true, 'ignored' => true]);
        }
        if ($registration['status'] === 'paid') {
            return $this->json(['ok' => true, 'alreadyPaid' => true]);
        }

        if ($event === 'payment.failed' || $gatewayStatus === 'failed') {
            $reason = (string) ($entity['error_description'] ?? 'The gateway reported the payment as failed.');
            Database::update('event_registrations', [
                'status'         => 'failed',
                'failure_reason' => mb_substr($reason, 0, 255),
                'updated_at'     => now(),
            ], 'id = ?', [(int) $registration['id']]);
            Audit::log(null, 'event_payment_failed_webhook', 'event_registration', (int) $registration['id'], (string) $registration['registration_no']);
            return $this->json(['ok' => true]);
        }

        if ($event === 'payment.captured' || $event === 'order.paid' || $gatewayStatus === 'captured') {
            $this->markPaid($registration, $paymentId);
        }

        return $this->json(['ok' => true]);
    }

    private function markPaid(array $registration, string $paymentId): void
    {
        Database::update('event_registrations', [
            'status'                => 'paid',
            'razorpay_payment_id'   => $paymentId === '' ? null : mb_substr($paymentId, 0, 120),
            'payment_ref'           => mb_substr((string) $registration['registration_no'], 0, 80),
            'failure_reason'        => null,
            'paid_at'               => now(),
            'updated_at'            => now(),
        ], 'id = ?', [(int) $registration['id']]);

        Audit::log(
            auth_id(),
            'event_payment_paid',
            'event_registration',
            (int) $registration['id'],
            $registration['registration_no'] . ' · ' . $registration['event_title'] . ' · ' . money($registration['amount'])
        );

        Mailer::sendTemplate(
            'event_payment_received',
            (string) $registration['email'],
            [
                'Name'          => $registration['name'],
                'Event'         => $registration['event_title'],
                'RegistrationNo' => $registration['registration_no'],
                'Amount'        => money($registration['amount']),
                'PaymentId'     => $paymentId,
            ],
            'Event registration confirmed — ' . $registration['registration_no'],
            '<p>Dear {{Name}},</p><p>We have received {{Amount}} for <strong>{{Event}}</strong>.</p>'
            . '<p>Your registration number is <strong>{{RegistrationNo}}</strong> and the Razorpay payment id is {{PaymentId}}.</p>'
            . '<p>Keep this e-mail for your records. If you need help, contact the national office with your registration number.</p>'
        );
    }

    private function openEvent(string $slug): ?array
    {
        $event = Database::fetch("SELECT * FROM events WHERE slug = ? AND status = 'published'", [$slug]);
        if (!$event) {
            flash('error', 'This event is not open for registration.');
            return null;
        }
        $fee = round((float) ($event['fee'] ?? 0), 2);
        if ($fee <= 0) {
            flash('error', 'This event does not require an online payment.');
            return null;
        }
        $event['fee'] = $fee;
        return $event;
    }
}
