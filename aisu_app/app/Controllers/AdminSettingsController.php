<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Settings;
use Aisu\Core\Upload;

final class AdminSettingsController extends Controller
{
    private const FIELDS = [
        'site' => [
            'label' => 'Organisation',
            'fields' => [
                'site.name' => ['Organisation name', 'text'],
                'site.short_name' => ['Short name', 'text'],
                'site.tagline' => ['Tagline', 'text'],
                'site.email' => ['Contact e-mail', 'email'],
                'site.phone' => ['Contact phone', 'text'],
                'site.address' => ['Address', 'textarea'],
            ],
        ],
        'social' => [
            'label' => 'Social links',
            'fields' => [
                'site.facebook' => ['Facebook URL', 'text'],
                'site.instagram' => ['Instagram URL', 'text'],
                'site.twitter' => ['X / Twitter URL', 'text'],
                'site.youtube' => ['YouTube URL', 'text'],
            ],
        ],
        'branding' => [
            'label' => 'Branding',
            'fields' => [
                'site.logo_path' => ['Organisation logo (used in the header, footer and certificates)', 'image'],
            ],
        ],
        'membership' => [
            'label' => 'Membership',
            'fields' => [
                'membership.primary_fee' => ['Primary membership fee (₹)', 'number'],
                'membership.student_fee' => ['Student membership fee (₹)', 'number'],
                'membership.validity_years' => ['Validity (years)', 'number'],
            ],
        ],
        'payments' => [
            'label' => 'Event payments (Razorpay)',
            'fields' => [
                'payments.razorpay_key_id' => ['Razorpay Key ID (rzp_test_… or rzp_live_…)', 'text'],
                'payments.razorpay_key_secret' => ['Razorpay Key Secret', 'password'],
                'payments.razorpay_webhook_secret' => ['Razorpay Webhook Secret', 'password'],
            ],
        ],
        'certificate' => [
            'label' => 'Certificates',
            'fields' => [
                'certificate.signatory' => ['Signatory name', 'text'],
                'certificate.signatory_title' => ['Signatory designation', 'text'],
            ],
        ],
    ];

    public function index(): string
    {
        return $this->admin('settings/index', [
            'title'  => 'Settings',
            'groups' => self::FIELDS,
            'values' => Settings::load(),
        ]);
    }

    public function save(): string
    {
        $allowed = [];
        foreach (self::FIELDS as $group) {
            foreach ($group['fields'] as $key => $meta) {
                $allowed[$key] = $meta[1];
            }
        }
        $saved = 0;
        foreach ($allowed as $key => $type) {
            if ($type === 'image') {
                $remove = !empty($_POST['remove_' . str_replace('.', '_', $key)]);
                if ($remove) {
                    $old = (string) Settings::get($key, '');
                    if ($old !== '') {
                        Upload::delete($old);
                    }
                    Settings::set($key, '');
                    $saved++;
                }
                $file = $this->settingFile($key);
                if ($file !== null) {
                    $result = Upload::storePublic($file, 'branding', ['jpg', 'jpeg', 'png', 'webp'], 2097152);
                    if (!$result['ok']) {
                        flash('error', $result['error']);
                        return redirect('admin/settings');
                    }
                    $old = (string) Settings::get($key, '');
                    if ($old !== '') {
                        Upload::delete($old);
                    }
                    Settings::set($key, $result['path']);
                    $saved++;
                }
                continue;
            }
            if ($this->settingValue($key) === null) {
                continue;
            }
            $value = trim((string) $this->settingValue($key));
            if ($type === 'password') {
                // A blank secret field means "keep the saved value".
                if ($value === '') {
                    continue;
                }
                if (strlen($value) < 12) {
                    flash('error', 'Razorpay secrets must be at least 12 characters. Check the key you copied from the Razorpay dashboard.');
                    return redirect('admin/settings');
                }
                Settings::set($key, $value);
                $saved++;
                continue;
            }
            if ($key === 'payments.razorpay_key_id' && $value !== '' && !preg_match('/^rzp_(test|live)_[A-Za-z0-9]+$/', $value)) {
                flash('error', 'The Razorpay Key ID must start with rzp_test_ (test mode) or rzp_live_ (live mode).');
                return redirect('admin/settings');
            }
            if ($type === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'One of the e-mail addresses is invalid.');
                return redirect('admin/settings');
            }
            Settings::set($key, $value);
            $saved++;
        }
        Audit::log(Auth::id(), 'settings_updated', 'system_settings', null, $saved . ' settings changed');
        flash('success', 'Settings saved.');
        return redirect('admin/settings');
    }

    /**
     * PHP rewrites dots in form field names to underscores, so "site.name"
     * arrives as "site_name". Accept either form.
     */
    private function settingValue(string $key): ?string
    {
        if (array_key_exists($key, $_POST)) {
            return (string) $_POST[$key];
        }
        $alternate = str_replace('.', '_', $key);
        return array_key_exists($alternate, $_POST) ? (string) $_POST[$alternate] : null;
    }

    /** @return array<string, mixed>|null */
    private function settingFile(string $key): ?array
    {
        $file = $_FILES[$key] ?? $_FILES[str_replace('.', '_', $key)] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }
}
