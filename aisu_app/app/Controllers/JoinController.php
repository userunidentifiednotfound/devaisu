<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\IdGenerator;
use Aisu\Core\Mailer;
use Aisu\Core\Notifier;
use Aisu\Core\Upload;
use Aisu\Core\Validator;

final class JoinController extends Controller
{
    private function states(): array
    {
        return Database::fetchAll('SELECT id, name, code FROM states WHERE is_active = 1 ORDER BY name');
    }

    public function index(): string
    {
        return $this->view('join/index', [
            'title'  => 'Join AISU4India',
            'counts' => [
                'primary'  => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'active'"),
                'student'  => (int) Database::value("SELECT COUNT(*) FROM student_memberships WHERE status = 'active'"),
                'affiliated' => (int) Database::value("SELECT COUNT(*) FROM affiliation_applications WHERE status = 'approved'"),
                'innovation' => (int) Database::value('SELECT COUNT(*) FROM innovation_proposals'),
            ],
        ]);
    }

    public function primaryForm(): string
    {
        return $this->view('join/primary', [
            'title'  => 'Primary Membership Application',
            'states' => $this->states(),
            'errors' => $this->takeErrors(),
            'fee'    => setting('membership.primary_fee', '100'),
            'years'  => (int) setting('membership.validity_years', 3),
        ]);
    }

    public function primarySubmit(): string
    {
        $data = $this->applicationData();
        $errors = $this->validateApplication($data);
        $uploads = [];
        foreach (['photo' => 'photo_path', 'id_proof' => 'id_proof_path', 'signature' => 'signature_path'] as $field => $column) {
            $file = $this->file($field);
            if ($file !== null) {
                $result = Upload::storePrivate($file, 'applications', ['pdf', 'jpg', 'jpeg', 'png'], 3145728);
                if (!$result['ok']) {
                    $errors[$field] = $result['error'];
                    continue;
                }
                $uploads[$column] = $result['path'];
            }
        }
        if (!$errors && !empty($data['email'])) {
            $duplicate = Database::value(
                "SELECT COUNT(*) FROM member_applications WHERE LOWER(email) = ? AND membership_type = 'primary' AND status IN ('submitted','under_review','additional_info')",
                [$data['email']]
            );
            if ($duplicate) {
                $errors['email'] = 'An application with this e-mail is already under review.';
            }
        }
        if ($errors) {
            foreach ($uploads as $path) {
                Upload::delete($path);
            }
            return $this->failed($errors, 'join/primary');
        }

        $stateCode = (string) Database::value('SELECT code FROM states WHERE id = ?', [(int) $data['state_id']]);
        $applicationNo = IdGenerator::next('AISUAPP', $stateCode, 6);
        $id = Database::insert('member_applications', array_merge($data, $uploads, [
            'application_no'  => $applicationNo,
            'membership_type' => 'primary',
            'status'          => 'submitted',
            'ip_address'      => mb_substr(client_ip(), 0, 45),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]));

        Mailer::sendTemplate('application_received', $data['email'], [
            'Name'            => $data['full_name'],
            'ApplicationNo'   => $applicationNo,
            'Programme'       => 'Primary Membership',
            'Portal'          => url('complaints/track'),
        ], 'Application received — ' . $applicationNo, '<p>Dear {{Name}},</p><p>Your AISU primary membership application <strong>{{ApplicationNo}}</strong> has been received and is under review. Keep this number for all future correspondence.</p><p>You will be notified by e-mail once a decision is made.</p>');

        Audit::log(null, 'application_submitted', 'member_application', $id, 'Primary membership ' . $applicationNo);
        clear_old();
        return $this->view('join/success', [
            'title'         => 'Application submitted',
            'applicationNo' => $applicationNo,
            'kind'          => 'Primary membership',
            'email'         => $data['email'],
        ]);
    }

    public function studentForm(): string
    {
        return $this->view('join/student', [
            'title'  => 'Student Membership Application',
            'states' => $this->states(),
            'errors' => $this->takeErrors(),
            'fee'    => setting('membership.student_fee', '50'),
        ]);
    }

    public function studentSubmit(): string
    {
        $data = $this->applicationData();
        $errors = $this->validateApplication($data);
        $uploads = [];
        foreach (['photo' => 'photo_path', 'id_proof' => 'id_proof_path'] as $field => $column) {
            $file = $this->file($field);
            if ($file !== null) {
                $result = Upload::storePrivate($file, 'applications', ['pdf', 'jpg', 'jpeg', 'png'], 3145728);
                if (!$result['ok']) {
                    $errors[$field] = $result['error'];
                    continue;
                }
                $uploads[$column] = $result['path'];
            }
        }
        if (trim((string) $data['course']) === '') {
            $errors['course'] = 'Course is required.';
        }
        if ($errors) {
            foreach ($uploads as $path) {
                Upload::delete($path);
            }
            return $this->failed($errors, 'join/student');
        }

        $stateCode = (string) Database::value('SELECT code FROM states WHERE id = ?', [(int) $data['state_id']]);
        $applicationNo = IdGenerator::next('AISUSMAPP', $stateCode, 6);
        $id = Database::insert('member_applications', array_merge($data, $uploads, [
            'application_no'  => $applicationNo,
            'membership_type' => 'student',
            'status'          => 'submitted',
            'ip_address'      => mb_substr(client_ip(), 0, 45),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]));

        Mailer::sendTemplate('application_received', $data['email'], [
            'Name'          => $data['full_name'],
            'ApplicationNo' => $applicationNo,
            'Programme'     => 'Student Membership',
        ], 'Application received — ' . $applicationNo, '<p>Dear {{Name}},</p><p>Your AISU student membership application <strong>{{ApplicationNo}}</strong> has been received. The campus coordinator will review it shortly.</p>');

        Audit::log(null, 'application_submitted', 'member_application', $id, 'Student membership ' . $applicationNo);
        clear_old();
        return $this->view('join/success', [
            'title'         => 'Application submitted',
            'applicationNo' => $applicationNo,
            'kind'          => 'Student membership',
            'email'         => $data['email'],
        ]);
    }

    public function affiliationForm(): string
    {
        return $this->view('join/affiliation', [
            'title'  => 'Institutional Affiliation',
            'states' => $this->states(),
            'errors' => $this->takeErrors(),
        ]);
    }

    public function affiliationSubmit(): string
    {
        $data = [
            'institution_name' => (string) $this->post('institution_name', ''),
            'institution_type' => (string) $this->post('institution_type', 'college'),
            'state_id'         => $this->int('state_id'),
            'district_id'      => $this->int('district_id') ?: null,
            'address'          => (string) $this->post('address', ''),
            'pincode'          => (string) $this->post('pincode', ''),
            'principal_name'   => (string) $this->post('principal_name', ''),
            'contact_person'   => (string) $this->post('contact_person', ''),
            'designation'      => (string) $this->post('designation', ''),
            'email'            => strtolower((string) $this->post('email', '')),
            'mobile'           => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'website'          => (string) $this->post('website', ''),
            'established_year' => $this->int('established_year') ?: null,
            'student_count'    => $this->int('student_count') ?: null,
        ];
        $errors = array_filter([
            'institution_name' => Validator::required($data['institution_name']),
            'state_id'         => $data['state_id'] > 0 ? null : 'Select a state.',
            'contact_person'   => Validator::required($data['contact_person']),
            'email'            => Validator::email($data['email']),
            'mobile'           => Validator::mobile($data['mobile']),
            'pincode'          => Validator::pincode($data['pincode']),
        ]);
        $file = $this->file('document');
        $documentPath = null;
        if ($file !== null) {
            $result = Upload::storePrivate($file, 'affiliations', ['pdf'], 5242880);
            if ($result['ok']) {
                $documentPath = $result['path'];
            } else {
                $errors['document'] = $result['error'];
            }
        }
        if ($errors) {
            return $this->failed($errors, 'join/affiliation');
        }

        $applicationNo = IdGenerator::next('AISUAFF', '', 5);
        $id = Database::insert('affiliation_applications', array_merge($data, [
            'application_no'  => $applicationNo,
            'document_path'   => $documentPath,
            'status'          => 'submitted',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]));
        Mailer::sendTemplate('affiliation_received', $data['email'], [
            'Institution'   => $data['institution_name'],
            'ApplicationNo' => $applicationNo,
        ], 'Affiliation request received — ' . $applicationNo, '<p>Dear {{Institution}},</p><p>Your affiliation request <strong>{{ApplicationNo}}</strong> has been received. The national office will review the submitted documents and contact you.</p>');
        Audit::log(null, 'affiliation_submitted', 'affiliation_application', $id, $applicationNo);
        clear_old();
        return $this->view('join/success', [
            'title'         => 'Affiliation request submitted',
            'applicationNo' => $applicationNo,
            'kind'          => 'Institutional affiliation',
            'email'         => $data['email'],
        ]);
    }

    public function innovationForm(): string
    {
        return $this->view('join/innovation', [
            'title'  => 'Innovation Cell Proposal',
            'errors' => $this->takeErrors(),
        ]);
    }

    public function innovationSubmit(): string
    {
        if (!Auth::check()) {
            $_SESSION['_intended'] = '/join/innovation';
            flash('error', 'Create an account or sign in to submit an innovation proposal.');
            return redirect('login');
        }
        $data = [
            'title'             => (string) $this->post('title', ''),
            'category'          => (string) $this->post('category', ''),
            'summary'           => (string) $this->post('summary', ''),
            'problem_statement' => (string) $this->post('problem_statement', ''),
            'solution'          => (string) $this->post('solution', ''),
            'stage'             => (string) $this->post('stage', 'idea'),
            'team_size'         => max(1, $this->int('team_size', 1)),
            'support_required'  => (string) $this->post('support_required', ''),
        ];
        $errors = array_filter([
            'title'             => Validator::required($data['title']) ?: Validator::length($data['title'], 5, 190, 'Title'),
            'category'          => Validator::required($data['category']),
            'summary'           => Validator::required($data['summary']) ?: Validator::length($data['summary'], 30, 2000, 'Summary'),
            'problem_statement' => Validator::required($data['problem_statement']) ?: Validator::length($data['problem_statement'], 30, 5000, 'Problem statement'),
            'solution'          => Validator::required($data['solution']) ?: Validator::length($data['solution'], 30, 5000, 'Proposed solution'),
            'stage'             => Validator::in($data['stage'], ['idea', 'prototype', 'pilot']),
        ]);
        $file = $this->file('attachment');
        $attachment = null;
        if ($file !== null) {
            $result = Upload::storePrivate($file, 'innovation', ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
            if ($result['ok']) {
                $attachment = $result['path'];
            } else {
                $errors['attachment'] = $result['error'];
            }
        }
        if ($errors) {
            return $this->failed($errors, 'join/innovation');
        }

        $proposalNo = IdGenerator::innovation();
        $id = Database::insert('innovation_proposals', array_merge($data, [
            'proposal_no'     => $proposalNo,
            'user_id'         => Auth::id(),
            'attachment_path' => $attachment,
            'status'          => 'submitted',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]));
        Notifier::push(Auth::id(), 'Proposal submitted', 'Your innovation proposal ' . $proposalNo . ' is under review.', 'dashboard/applications');
        Mailer::sendTemplate('innovation_received', (string) Auth::user()['email'], [
            'Name'       => Auth::user()['name'],
            'ProposalNo' => $proposalNo,
            'Title'      => $data['title'],
        ], 'Innovation proposal received — ' . $proposalNo, '<p>Dear {{Name}},</p><p>Your proposal <strong>{{Title}}</strong> ({{ProposalNo}}) has been received by the AISU Innovation Cell.</p>');
        Audit::log(Auth::id(), 'innovation_submitted', 'innovation_proposal', $id, $proposalNo);
        clear_old();
        return $this->view('join/success', [
            'title'         => 'Proposal submitted',
            'applicationNo' => $proposalNo,
            'kind'          => 'Innovation Cell proposal',
            'email'         => (string) Auth::user()['email'],
        ]);
    }

    private function applicationData(): array
    {
        return [
            'full_name'     => (string) $this->post('full_name', ''),
            'father_name'   => (string) $this->post('father_name', ''),
            'mother_name'   => (string) $this->post('mother_name', ''),
            'dob'           => (string) $this->post('dob', ''),
            'gender'        => (string) $this->post('gender', ''),
            'category'      => (string) $this->post('category', ''),
            'email'         => strtolower((string) $this->post('email', '')),
            'mobile'        => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'alt_mobile'    => preg_replace('/\D/', '', (string) $this->post('alt_mobile', '')) ?? '',
            'address'       => (string) $this->post('address', ''),
            'state_id'      => $this->int('state_id'),
            'district_id'   => $this->int('district_id') ?: null,
            'institution_name' => (string) $this->post('institution_name', ''),
            'course'        => (string) $this->post('course', ''),
            'year_of_study' => (string) $this->post('year_of_study', ''),
            'student_id_no' => (string) $this->post('student_id_no', ''),
            'position_interested' => (string) $this->post('position_interested', ''),
            'motivation'    => (string) $this->post('motivation', ''),
        ];
    }

    private function validateApplication(array $data): array
    {
        $errors = array_filter([
            'full_name' => Validator::required($data['full_name']) ?: Validator::length($data['full_name'], 3, 150, 'Full name'),
            'email'     => Validator::email($data['email']),
            'mobile'    => Validator::mobile($data['mobile']),
            'dob'       => Validator::date($data['dob']) ?: ($data['dob'] === '' ? 'Date of birth is required.' : null),
            'gender'    => Validator::in($data['gender'], ['male', 'female', 'other']),
            'state_id'  => $data['state_id'] > 0 ? null : 'Select your state.',
            'institution_name' => Validator::required($data['institution_name']),
            'address'   => Validator::required($data['address']),
        ]);
        if (empty($_POST['declaration'])) {
            $errors['declaration'] = 'You must accept the declaration.';
        }
        return $errors;
    }
}
