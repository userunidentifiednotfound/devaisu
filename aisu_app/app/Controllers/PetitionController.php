<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\IdGenerator;
use Aisu\Core\Mailer;
use Aisu\Core\Paginator;
use Aisu\Core\Upload;
use Aisu\Core\Validator;

final class PetitionController extends Controller
{
    public const CATEGORIES = [
        'student_rights' => 'Student rights',
        'academic'       => 'Academic policy',
        'campus_facility'=> 'Campus facilities',
        'fee'            => 'Fees & scholarships',
        'transport'      => 'Transport',
        'other'          => 'Other',
    ];

    public function index(): string
    {
        $pager = Paginator::make(
            'SELECT COUNT(*) FROM petitions WHERE status <> ?',
            'SELECT * FROM petitions WHERE status <> ? ORDER BY support_count DESC, id DESC',
            ['closed'],
            $this->page(),
            9
        );
        return $this->view('petitions/index', [
            'title' => 'Petitions',
            'pager' => $pager,
        ]);
    }

    public function create(): string
    {
        return $this->view('petitions/create', [
            'title'      => 'File a Petition',
            'categories' => self::CATEGORIES,
            'states'     => Database::fetchAll('SELECT id, name FROM states WHERE is_active = 1 ORDER BY name'),
            'errors'     => $this->takeErrors(),
        ]);
    }

    public function store(): string
    {
        $anonymous = !empty($_POST['is_anonymous']);
        $data = [
            'title'             => (string) $this->post('title', ''),
            'description'       => (string) $this->post('description', ''),
            'category'          => (string) $this->post('category', ''),
            'state_id'          => $this->int('state_id') ?: null,
            'institution_name'  => (string) $this->post('institution_name', ''),
            'is_anonymous'      => $anonymous ? 1 : 0,
            'petitioner_name'   => $anonymous ? null : (string) $this->post('name', ''),
            'petitioner_email'  => $anonymous ? null : strtolower((string) $this->post('email', '')),
            'petitioner_mobile' => $anonymous ? null : (preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? ''),
        ];

        $demands = [];
        $rawDemands = $_POST['demands'] ?? [];
        if (is_array($rawDemands)) {
            foreach ($rawDemands as $demand) {
                $demand = trim((string) $demand);
                if ($demand !== '') {
                    $demands[] = mb_substr($demand, 0, 300);
                }
            }
        }
        $demands = array_slice($demands, 0, 10);

        $errors = array_filter([
            'title'       => Validator::required($data['title']) ?: Validator::length($data['title'], 10, 190, 'Title'),
            'description' => Validator::required($data['description']) ?: Validator::length($data['description'], 30, 10000, 'Description'),
            'category'    => Validator::in($data['category'], array_keys(self::CATEGORIES)),
            'name'        => $anonymous ? null : Validator::required($data['petitioner_name']),
            'email'       => $anonymous ? null : Validator::email($data['petitioner_email']),
            'demands'     => $demands === [] ? 'Add at least one specific demand.' : null,
        ]);

        $photos = $this->photoFiles('photos');
        if (count($photos) > 3) {
            $errors['photos'] = 'Upload at most three proof photos.';
        }
        foreach ($photos as $photo) {
            if ((int) ($photo['size'] ?? 0) > 1048576) {
                $errors['photos'] = 'Each proof photo must be under 1 MB after compression.';
                break;
            }
        }
        if (empty($_POST['declaration'])) {
            $errors['declaration'] = 'Please confirm the information is accurate.';
        }
        if ($errors) {
            return $this->failed($errors, 'petitions/create');
        }

        $reference = IdGenerator::reference('AISUP', 6);
        $id = Database::insert('petitions', array_merge($data, [
            'reference_no'  => $reference,
            'demands'       => json_encode($demands, JSON_UNESCAPED_UNICODE),
            'status'        => 'open',
            'support_count' => 0,
            'ip_address'    => mb_substr(client_ip(), 0, 45),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]));

        $stored = [];
        foreach ($photos as $photo) {
            $result = Upload::storePrivate($photo, 'petitions/' . $id, ['jpg', 'jpeg', 'png', 'webp'], 1048576);
            if (!$result['ok']) {
                foreach ($stored as $path) {
                    Upload::delete($path);
                }
                Database::delete('petition_photos', 'petition_id = ?', [$id]);
                Database::delete('petitions', 'id = ?', [$id]);
                return $this->failed(['photos' => $result['error'] ?? 'Could not upload the proof photo.'], 'petitions/create');
            }
            $stored[] = $result['path'];
            Database::insert('petition_photos', [
                'petition_id' => $id,
                'path'        => $result['path'],
                'created_at'  => now(),
            ]);
        }

        if (!$anonymous && $data['petitioner_email']) {
            Mailer::sendTemplate('petition_received', $data['petitioner_email'], [
                'Name'      => $data['petitioner_name'],
                'Reference' => $reference,
                'Title'     => $data['title'],
                'Link'      => url('petitions/' . $id),
            ], 'Petition filed — ' . $reference, '<p>Dear {{Name}},</p><p>Your petition <strong>{{Title}}</strong> has been filed with reference <strong>{{Reference}}</strong>.</p><p>Share the link with supporters: <a href="{{Link}}">{{Link}}</a></p>');
        }
        clear_old();
        return $this->view('petitions/success', [
            'title'     => 'Petition filed',
            'reference' => $reference,
            'petitionId'=> $id,
        ]);
    }

    public function show(string $id): string
    {
        $petition = Database::fetch('SELECT * FROM petitions WHERE id = ?', [(int) $id]);
        if (!$petition) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Petition not found']);
        }
        $photos = Database::fetchAll(
            'SELECT id FROM petition_photos WHERE petition_id = ? ORDER BY id ASC',
            [(int) $petition['id']]
        );
        $supporters = Database::fetchAll(
            'SELECT name, created_at FROM petition_supports WHERE petition_id = ? ORDER BY id DESC LIMIT 5',
            [(int) $petition['id']]
        );
        $demands = json_decode((string) ($petition['demands'] ?? '[]'), true);
        return $this->view('petitions/show', [
            'title'      => $petition['title'],
            'petition'   => $petition,
            'demands'    => is_array($demands) ? $demands : [],
            'photoCount' => count($photos),
            'supporters' => $supporters,
            'errors'     => $this->takeErrors(),
            'metaDescription' => mb_strimwidth((string) $petition['description'], 0, 155, '…'),
        ]);
    }

    public function support(string $id): string
    {
        $petition = Database::fetch('SELECT * FROM petitions WHERE id = ?', [(int) $id]);
        if (!$petition) {
            flash('error', 'Petition not found.');
            return redirect('petitions');
        }
        $name = (string) $this->post('name', '');
        $email = strtolower((string) $this->post('email', ''));
        $errors = array_filter([
            'name'  => Validator::required($name) ?: Validator::length($name, 2, 150, 'Name'),
            'email' => Validator::email($email),
        ]);
        if ($errors) {
            return $this->failed($errors, 'petitions/' . $petition['id']);
        }
        $exists = Database::value(
            'SELECT id FROM petition_supports WHERE petition_id = ? AND LOWER(email) = ?',
            [(int) $petition['id'], $email]
        );
        if ($exists) {
            flash('error', 'This e-mail has already supported this petition.');
            return redirect('petitions/' . $petition['id']);
        }
        Database::transaction(function () use ($petition, $name, $email): void {
            Database::insert('petition_supports', [
                'petition_id' => (int) $petition['id'],
                'name'        => $name,
                'email'       => $email,
                'created_at'  => now(),
            ]);
            Database::run(
                'UPDATE petitions SET support_count = support_count + 1, updated_at = ? WHERE id = ?',
                [now(), (int) $petition['id']]
            );
        });
        if (!empty($petition['petitioner_email'])) {
            Mailer::sendTemplate('petition_support', (string) $petition['petitioner_email'], [
                'Name'      => $petition['petitioner_name'] ?: 'Petitioner',
                'Title'     => $petition['title'],
                'Supporter' => $name,
                'Count'     => (int) $petition['support_count'] + 1,
                'Link'      => url('petitions/' . $petition['id']),
            ], 'New supporter for your petition', '<p>Dear {{Name}},</p><p><strong>{{Supporter}}</strong> supported your petition <strong>{{Title}}</strong>. Total supporters: <strong>{{Count}}</strong>.</p>');
        }
        flash('success', 'Your support has been recorded.');
        return redirect('petitions/' . $petition['id']);
    }

    /** @return array<int, array{name:string,type:string,tmp_name:string,error:int,size:int}> */
    private function photoFiles(string $key): array
    {
        if (!isset($_FILES[$key]) || !is_array($_FILES[$key])) {
            return [];
        }
        $file = $_FILES[$key];
        $files = [];
        if (is_array($file['name'] ?? null)) {
            foreach ($file['name'] as $index => $name) {
                $error = (int) ($file['error'][$index] ?? UPLOAD_ERR_NO_FILE);
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $files[] = [
                    'name'     => (string) $name,
                    'type'     => (string) ($file['type'][$index] ?? ''),
                    'tmp_name' => (string) ($file['tmp_name'][$index] ?? ''),
                    'error'    => $error,
                    'size'     => (int) ($file['size'][$index] ?? 0),
                ];
            }
            return $files;
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $files[] = [
                'name'     => (string) ($file['name'] ?? ''),
                'type'     => (string) ($file['type'] ?? ''),
                'tmp_name' => (string) ($file['tmp_name'] ?? ''),
                'error'    => (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE),
                'size'     => (int) ($file['size'] ?? 0),
            ];
        }
        return $files;
    }
}
