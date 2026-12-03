<?php
declare(strict_types=1);

/**
 * Single source of truth for the AISU4India schema.
 *
 * Column definitions use standard SQL that both MySQL 8 and SQLite accept.
 * Indexes and unique keys are declared separately so tools/dump_schema.php can
 * emit both database/schema.sql (MySQL) and database/schema.sqlite.sql.
 *
 * Primary keys are always `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` in
 * MySQL and `INTEGER PRIMARY KEY AUTOINCREMENT` in SQLite.
 * Foreign keys are enforced by the application layer (portable across hosts);
 * every relationship column is indexed.
 */

$timestamps = [
    'created_at' => 'DATETIME NOT NULL',
    'updated_at' => 'DATETIME NULL',
];

return [
    'tables' => [

        'organizational_levels' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(60) NOT NULL',
                'slug' => 'VARCHAR(60) NOT NULL UNIQUE',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
        ],

        'states' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(120) NOT NULL',
                'code' => 'VARCHAR(3) NOT NULL UNIQUE',
                'region' => 'VARCHAR(60) NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
            'indexes' => [['name'], ['region']],
        ],

        'districts' => [
            'columns' => [
                'id' => 'id',
                'state_id' => 'BIGINT NOT NULL',
                'name' => 'VARCHAR(120) NOT NULL',
                'code' => 'VARCHAR(10) NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
            'indexes' => [['state_id'], ['state_id', 'name']],
        ],

        'mandals' => [
            'columns' => [
                'id' => 'id',
                'district_id' => 'BIGINT NOT NULL',
                'name' => 'VARCHAR(120) NOT NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
            'indexes' => [['district_id'], ['district_id', 'name']],
        ],

        'institutions' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(190) NOT NULL',
                'code' => 'VARCHAR(40) NULL UNIQUE',
                'type' => "VARCHAR(30) NOT NULL DEFAULT 'college'",
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'address' => 'VARCHAR(255) NULL',
                'pincode' => 'VARCHAR(10) NULL',
                'contact_person' => 'VARCHAR(150) NULL',
                'contact_email' => 'VARCHAR(190) NULL',
                'contact_mobile' => 'VARCHAR(20) NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
            'indexes' => [['state_id'], ['district_id'], ['name']],
        ],

        'departments' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(150) NOT NULL',
                'slug' => 'VARCHAR(150) NOT NULL UNIQUE',
                'description' => 'TEXT NULL',
                'head_name' => 'VARCHAR(150) NULL',
                'email' => 'VARCHAR(190) NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
        ],

        'roles' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(120) NOT NULL',
                'slug' => 'VARCHAR(120) NOT NULL UNIQUE',
                'level' => "VARCHAR(30) NOT NULL DEFAULT 'national'",
                'is_super' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'description' => 'VARCHAR(255) NULL',
            ] + $timestamps,
        ],

        'permissions' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(150) NOT NULL',
                'slug' => 'VARCHAR(120) NOT NULL UNIQUE',
                'module' => 'VARCHAR(60) NOT NULL',
                'description' => 'VARCHAR(255) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['module']],
        ],

        'role_permissions' => [
            'columns' => [
                'role_id' => 'BIGINT NOT NULL',
                'permission_id' => 'BIGINT NOT NULL',
            ],
            'primary' => ['role_id', 'permission_id'],
            'indexes' => [['permission_id']],
        ],

        'user_roles' => [
            'columns' => [
                'id' => 'id',
                'user_id' => 'BIGINT NOT NULL',
                'role_id' => 'BIGINT NOT NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'mandal_id' => 'BIGINT NULL',
                'institution_id' => 'BIGINT NULL',
                'department_id' => 'BIGINT NULL',
                'assigned_by' => 'BIGINT NULL',
                'assigned_at' => 'DATETIME NOT NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ],
            'indexes' => [['user_id'], ['role_id'], ['state_id']],
        ],

        'users' => [
            'columns' => [
                'id' => 'id',
                'user_type' => "VARCHAR(30) NOT NULL DEFAULT 'general'",
                'name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL UNIQUE',
                'mobile' => 'VARCHAR(20) NULL UNIQUE',
                'password_hash' => 'VARCHAR(255) NOT NULL',
                'member_code' => 'VARCHAR(40) NULL UNIQUE',
                'avatar' => 'VARCHAR(255) NULL',
                'designation' => 'VARCHAR(150) NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'active'",
                'email_verified_at' => 'DATETIME NULL',
                'must_change_password' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'activation_token' => 'VARCHAR(64) NULL',
                'activation_expires_at' => 'DATETIME NULL',
                'reset_token' => 'VARCHAR(64) NULL',
                'reset_expires_at' => 'DATETIME NULL',
                'last_login_at' => 'DATETIME NULL',
                'failed_attempts' => 'INT NOT NULL DEFAULT 0',
                'locked_until' => 'DATETIME NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'mandal_id' => 'BIGINT NULL',
                'institution_id' => 'BIGINT NULL',
                'department_id' => 'BIGINT NULL',
                'deleted_at' => 'DATETIME NULL',
            ] + $timestamps,
            'indexes' => [['user_type'], ['status'], ['state_id'], ['district_id'], ['created_at']],
        ],

        'member_applications' => [
            'columns' => [
                'id' => 'id',
                'application_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'membership_type' => "VARCHAR(20) NOT NULL DEFAULT 'primary'",
                'user_id' => 'BIGINT NULL',
                'full_name' => 'VARCHAR(150) NOT NULL',
                'father_name' => 'VARCHAR(150) NULL',
                'mother_name' => 'VARCHAR(150) NULL',
                'dob' => 'DATE NULL',
                'gender' => 'VARCHAR(20) NULL',
                'category' => 'VARCHAR(30) NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NOT NULL',
                'alt_mobile' => 'VARCHAR(20) NULL',
                'address' => 'TEXT NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'mandal_id' => 'BIGINT NULL',
                'institution_id' => 'BIGINT NULL',
                'institution_name' => 'VARCHAR(190) NULL',
                'course' => 'VARCHAR(120) NULL',
                'year_of_study' => 'VARCHAR(40) NULL',
                'student_id_no' => 'VARCHAR(60) NULL',
                'position_interested' => 'VARCHAR(120) NULL',
                'motivation' => 'TEXT NULL',
                'photo_path' => 'VARCHAR(255) NULL',
                'id_proof_path' => 'VARCHAR(255) NULL',
                'signature_path' => 'VARCHAR(255) NULL',
                'status' => "VARCHAR(30) NOT NULL DEFAULT 'submitted'",
                'review_notes' => 'TEXT NULL',
                'reviewed_by' => 'BIGINT NULL',
                'reviewed_at' => 'DATETIME NULL',
                'membership_id' => 'BIGINT NULL',
                'ip_address' => 'VARCHAR(45) NULL',
            ] + $timestamps,
            'indexes' => [['status'], ['membership_type'], ['email'], ['state_id'], ['created_at']],
        ],

        'primary_memberships' => [
            'columns' => [
                'id' => 'id',
                'membership_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'user_id' => 'BIGINT NULL',
                'application_id' => 'BIGINT NULL',
                'full_name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'institution_id' => 'BIGINT NULL',
                'designation' => 'VARCHAR(150) NULL',
                'joined_on' => 'DATE NOT NULL',
                'valid_from' => 'DATE NOT NULL',
                'valid_until' => 'DATE NOT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'active'",
                'approved_by' => 'BIGINT NULL',
                'approved_at' => 'DATETIME NULL',
                'renewal_count' => 'INT NOT NULL DEFAULT 0',
            ] + $timestamps,
            'indexes' => [['status'], ['valid_until'], ['state_id'], ['user_id']],
        ],

        'student_memberships' => [
            'columns' => [
                'id' => 'id',
                'membership_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'user_id' => 'BIGINT NULL',
                'application_id' => 'BIGINT NULL',
                'full_name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'institution_id' => 'BIGINT NULL',
                'course' => 'VARCHAR(120) NULL',
                'year_of_study' => 'VARCHAR(40) NULL',
                'valid_from' => 'DATE NOT NULL',
                'valid_until' => 'DATE NOT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'active'",
                'approved_by' => 'BIGINT NULL',
                'approved_at' => 'DATETIME NULL',
            ] + $timestamps,
            'indexes' => [['status'], ['state_id'], ['institution_id']],
        ],

        'affiliation_applications' => [
            'columns' => [
                'id' => 'id',
                'application_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'institution_name' => 'VARCHAR(190) NOT NULL',
                'institution_type' => 'VARCHAR(40) NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'address' => 'TEXT NULL',
                'pincode' => 'VARCHAR(10) NULL',
                'principal_name' => 'VARCHAR(150) NULL',
                'contact_person' => 'VARCHAR(150) NOT NULL',
                'designation' => 'VARCHAR(120) NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NOT NULL',
                'website' => 'VARCHAR(190) NULL',
                'established_year' => 'INT NULL',
                'student_count' => 'INT NULL',
                'document_path' => 'VARCHAR(255) NULL',
                'status' => "VARCHAR(30) NOT NULL DEFAULT 'submitted'",
                'review_notes' => 'TEXT NULL',
                'affiliation_no' => 'VARCHAR(40) NULL',
                'reviewed_by' => 'BIGINT NULL',
                'reviewed_at' => 'DATETIME NULL',
            ] + $timestamps,
            'indexes' => [['status'], ['state_id'], ['email']],
        ],

        'member_role_history' => [
            'columns' => [
                'id' => 'id',
                'user_id' => 'BIGINT NULL',
                'membership_no' => 'VARCHAR(40) NULL',
                'role_title' => 'VARCHAR(150) NOT NULL',
                'level' => 'VARCHAR(30) NOT NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'institution_id' => 'BIGINT NULL',
                'start_date' => 'DATE NULL',
                'end_date' => 'DATE NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'active'",
                'notes' => 'TEXT NULL',
                'created_by' => 'BIGINT NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['membership_no'], ['user_id'], ['level']],
        ],

        'membership_renewals' => [
            'columns' => [
                'id' => 'id',
                'membership_type' => "VARCHAR(20) NOT NULL DEFAULT 'primary'",
                'membership_id' => 'BIGINT NOT NULL',
                'membership_no' => 'VARCHAR(40) NOT NULL',
                'renewed_on' => 'DATE NOT NULL',
                'valid_from' => 'DATE NOT NULL',
                'valid_until' => 'DATE NOT NULL',
                'fee_amount' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'payment_ref' => 'VARCHAR(80) NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'completed'",
                'processed_by' => 'BIGINT NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['membership_no'], ['membership_type']],
        ],

        'competitions' => [
            'columns' => [
                'id' => 'id',
                'title' => 'VARCHAR(190) NOT NULL',
                'slug' => 'VARCHAR(190) NOT NULL UNIQUE',
                'program_code' => 'VARCHAR(20) NOT NULL',
                'category' => 'VARCHAR(80) NULL',
                'description' => 'TEXT NULL',
                'rules' => 'TEXT NULL',
                'eligibility' => 'TEXT NULL',
                'start_date' => 'DATE NULL',
                'end_date' => 'DATE NULL',
                'registration_deadline' => 'DATETIME NULL',
                'venue' => 'VARCHAR(190) NULL',
                'mode' => "VARCHAR(20) NOT NULL DEFAULT 'online'",
                'fee' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'max_participants' => 'INT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'draft'",
                'banner_path' => 'VARCHAR(255) NULL',
                'created_by' => 'BIGINT NULL',
            ] + $timestamps,
            'indexes' => [['status'], ['start_date'], ['category']],
        ],

        'competition_registrations' => [
            'columns' => [
                'id' => 'id',
                'registration_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'competition_id' => 'BIGINT NOT NULL',
                'user_id' => 'BIGINT NULL',
                'participant_name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NULL',
                'institution_name' => 'VARCHAR(190) NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'category' => 'VARCHAR(80) NULL',
                'team_name' => 'VARCHAR(150) NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'registered'",
                'notes' => 'TEXT NULL',
            ] + $timestamps,
            'indexes' => [['competition_id'], ['status'], ['email']],
        ],

        'competition_submissions' => [
            'columns' => [
                'id' => 'id',
                'registration_id' => 'BIGINT NOT NULL',
                'competition_id' => 'BIGINT NOT NULL',
                'title' => 'VARCHAR(190) NOT NULL',
                'description' => 'TEXT NULL',
                'file_path' => 'VARCHAR(255) NULL',
                'link' => 'VARCHAR(255) NULL',
                'submitted_at' => 'DATETIME NOT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'submitted'",
                'score' => 'DECIMAL(6,2) NULL',
                'remarks' => 'TEXT NULL',
                'evaluated_by' => 'BIGINT NULL',
                'evaluated_at' => 'DATETIME NULL',
            ],
            'indexes' => [['competition_id'], ['registration_id'], ['status']],
        ],

        'competition_evaluations' => [
            'columns' => [
                'id' => 'id',
                'submission_id' => 'BIGINT NOT NULL',
                'judge_id' => 'BIGINT NULL',
                'criteria_scores' => 'TEXT NULL',
                'total_score' => 'DECIMAL(6,2) NOT NULL DEFAULT 0',
                'comments' => 'TEXT NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['submission_id'], ['judge_id']],
        ],

        'competition_results' => [
            'columns' => [
                'id' => 'id',
                'competition_id' => 'BIGINT NOT NULL',
                'registration_id' => 'BIGINT NULL',
                'position' => 'INT NOT NULL DEFAULT 0',
                'award' => 'VARCHAR(120) NULL',
                'certificate_no' => 'VARCHAR(40) NULL',
                'time_taken_seconds' => 'INT NULL',
                'score' => 'DECIMAL(8,2) NULL',
                'published_at' => 'DATETIME NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['competition_id'], ['position']],
        ],

        'quiz_questions' => [
            'columns' => [
                'id' => 'id',
                'competition_id' => 'BIGINT NULL',
                'question' => 'TEXT NOT NULL',
                'option_a' => 'VARCHAR(255) NOT NULL',
                'option_b' => 'VARCHAR(255) NOT NULL',
                'option_c' => 'VARCHAR(255) NOT NULL',
                'option_d' => 'VARCHAR(255) NOT NULL',
                'correct_option' => 'VARCHAR(1) NOT NULL',
                'marks' => 'INT NOT NULL DEFAULT 1',
                'explanation' => 'TEXT NULL',
                'difficulty' => "VARCHAR(20) NOT NULL DEFAULT 'medium'",
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
            'indexes' => [['competition_id'], ['is_active']],
        ],

        'quiz_rooms' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(150) NOT NULL',
                'code' => 'VARCHAR(20) NOT NULL UNIQUE',
                'competition_id' => 'BIGINT NULL',
                'question_count' => 'INT NOT NULL DEFAULT 10',
                'duration_seconds' => 'INT NOT NULL DEFAULT 600',
                'starts_at' => 'DATETIME NULL',
                'ends_at' => 'DATETIME NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'draft'",
                'created_by' => 'BIGINT NULL',
            ] + $timestamps,
            'indexes' => [['status']],
        ],

        'quiz_attempts' => [
            'columns' => [
                'id' => 'id',
                'user_id' => 'BIGINT NULL',
                'quiz_room_id' => 'BIGINT NULL',
                'competition_id' => 'BIGINT NULL',
                'question_ids' => 'TEXT NULL',
                'started_at' => 'DATETIME NOT NULL',
                'expires_at' => 'DATETIME NOT NULL',
                'submitted_at' => 'DATETIME NULL',
                'duration_seconds' => 'INT NULL',
                'total_questions' => 'INT NOT NULL DEFAULT 0',
                'attempted' => 'INT NOT NULL DEFAULT 0',
                'correct' => 'INT NOT NULL DEFAULT 0',
                'wrong' => 'INT NOT NULL DEFAULT 0',
                'score' => 'DECIMAL(8,2) NOT NULL DEFAULT 0',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'in_progress'",
                'focus_loss_count' => 'INT NOT NULL DEFAULT 0',
                'ip_address' => 'VARCHAR(45) NULL',
                'user_agent' => 'VARCHAR(255) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['user_id'], ['status'], ['quiz_room_id']],
        ],

        'quiz_answers' => [
            'columns' => [
                'id' => 'id',
                'attempt_id' => 'BIGINT NOT NULL',
                'question_id' => 'BIGINT NOT NULL',
                'selected_option' => 'VARCHAR(1) NULL',
                'is_correct' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'answered_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['attempt_id'], ['question_id']],
        ],

        'quiz_room_participants' => [
            'columns' => [
                'id' => 'id',
                'room_id' => 'BIGINT NOT NULL',
                'user_id' => 'BIGINT NOT NULL',
                'attempt_id' => 'BIGINT NULL',
                'joined_at' => 'DATETIME NOT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'joined'",
            ],
            'indexes' => [['room_id'], ['user_id']],
        ],

        'quiz_events' => [
            'columns' => [
                'id' => 'id',
                'attempt_id' => 'BIGINT NOT NULL',
                'event_type' => 'VARCHAR(40) NOT NULL',
                'details' => 'VARCHAR(500) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['attempt_id'], ['event_type']],
        ],

        'certificate_templates' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(120) NOT NULL',
                'slug' => 'VARCHAR(120) NOT NULL UNIQUE',
                'body_html' => 'TEXT NOT NULL',
                'orientation' => "VARCHAR(20) NOT NULL DEFAULT 'landscape'",
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
        ],

        'certificates' => [
            'columns' => [
                'id' => 'id',
                'certificate_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'certificate_type' => 'VARCHAR(60) NOT NULL',
                'program_name' => 'VARCHAR(190) NOT NULL',
                'program_code' => 'VARCHAR(20) NOT NULL',
                'recipient_name' => 'VARCHAR(150) NOT NULL',
                'recipient_email' => 'VARCHAR(190) NULL',
                'user_id' => 'BIGINT NULL',
                'competition_id' => 'BIGINT NULL',
                'registration_id' => 'BIGINT NULL',
                'issue_date' => 'DATE NOT NULL',
                'valid_until' => 'DATE NULL',
                'template_id' => 'BIGINT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'issued'",
                'verification_code' => 'VARCHAR(40) NOT NULL',
                'pdf_path' => 'VARCHAR(255) NULL',
                'issued_by' => 'BIGINT NULL',
            ] + $timestamps,
            'indexes' => [['verification_code'], ['recipient_email'], ['status']],
        ],

        'certificate_generation_logs' => [
            'columns' => [
                'id' => 'id',
                'certificate_id' => 'BIGINT NULL',
                'batch_ref' => 'VARCHAR(40) NULL',
                'total' => 'INT NOT NULL DEFAULT 0',
                'generated_by' => 'BIGINT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'completed'",
                'notes' => 'TEXT NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['batch_ref'], ['certificate_id']],
        ],

        'complaints' => [
            'columns' => [
                'id' => 'id',
                'reference_no' => 'VARCHAR(30) NOT NULL UNIQUE',
                'category' => 'VARCHAR(80) NOT NULL',
                'subject' => 'VARCHAR(190) NOT NULL',
                'description' => 'TEXT NOT NULL',
                'is_anonymous' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'complainant_name' => 'VARCHAR(150) NULL',
                'complainant_email' => 'VARCHAR(190) NULL',
                'complainant_mobile' => 'VARCHAR(20) NULL',
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'state_assignee_id' => 'BIGINT NULL',
                'allocated_at' => 'DATETIME NULL',
                'district_assigned_at' => 'DATETIME NULL',
                'institution_name' => 'VARCHAR(190) NULL',
                'attachment_path' => 'VARCHAR(255) NULL',
                'status' => "VARCHAR(30) NOT NULL DEFAULT 'open'",
                'priority' => "VARCHAR(20) NOT NULL DEFAULT 'normal'",
                'assigned_to' => 'BIGINT NULL',
                'resolution' => 'TEXT NULL',
                'resolved_at' => 'DATETIME NULL',
                'ip_address' => 'VARCHAR(45) NULL',
            ] + $timestamps,
            'indexes' => [['status'], ['category'], ['assigned_to'], ['created_at'], ['state_id'], ['state_assignee_id']],
        ],

        'complaint_actions' => [
            'columns' => [
                'id' => 'id',
                'complaint_id' => 'BIGINT NOT NULL',
                'action_by' => 'BIGINT NULL',
                'action_type' => 'VARCHAR(40) NOT NULL',
                'note' => 'TEXT NULL',
                'old_status' => 'VARCHAR(30) NULL',
                'new_status' => 'VARCHAR(30) NULL',
                'is_internal' => 'TINYINT(1) NOT NULL DEFAULT 1',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['complaint_id']],
        ],

        'petitions' => [
            'columns' => [
                'id' => 'id',
                'reference_no' => 'VARCHAR(30) NOT NULL UNIQUE',
                'title' => 'VARCHAR(190) NOT NULL',
                'description' => 'TEXT NOT NULL',
                'category' => "VARCHAR(80) NOT NULL DEFAULT 'student_rights'",
                'state_id' => 'BIGINT NULL',
                'institution_name' => 'VARCHAR(190) NULL',
                'petitioner_name' => 'VARCHAR(150) NULL',
                'petitioner_email' => 'VARCHAR(190) NULL',
                'petitioner_mobile' => 'VARCHAR(20) NULL',
                'is_anonymous' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'demands' => 'TEXT NULL',
                'status' => "VARCHAR(30) NOT NULL DEFAULT 'open'",
                'support_count' => 'INT NOT NULL DEFAULT 0',
                'ip_address' => 'VARCHAR(45) NULL',
            ] + $timestamps,
            'indexes' => [['status'], ['state_id'], ['created_at']],
        ],

        'petition_photos' => [
            'columns' => [
                'id' => 'id',
                'petition_id' => 'BIGINT NOT NULL',
                'path' => 'VARCHAR(255) NOT NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['petition_id']],
        ],

        'petition_supports' => [
            'columns' => [
                'id' => 'id',
                'petition_id' => 'BIGINT NOT NULL',
                'name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['petition_id'], ['email']],
        ],

        'internships' => [
            'columns' => [
                'id' => 'id',
                'title' => 'VARCHAR(190) NOT NULL',
                'slug' => 'VARCHAR(190) NOT NULL UNIQUE',
                'department' => 'VARCHAR(120) NULL',
                'description' => 'TEXT NULL',
                'eligibility' => 'TEXT NULL',
                'duration' => 'VARCHAR(80) NULL',
                'mode' => "VARCHAR(20) NOT NULL DEFAULT 'remote'",
                'location' => 'VARCHAR(150) NULL',
                'seats' => 'INT NOT NULL DEFAULT 1',
                'stipend' => 'VARCHAR(80) NULL',
                'start_date' => 'DATE NULL',
                'end_date' => 'DATE NULL',
                'application_deadline' => 'DATE NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'open'",
            ] + $timestamps,
            'indexes' => [['status'], ['department']],
        ],

        'internship_applications' => [
            'columns' => [
                'id' => 'id',
                'application_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'internship_id' => 'BIGINT NOT NULL',
                'user_id' => 'BIGINT NULL',
                'full_name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NULL',
                'institution_name' => 'VARCHAR(190) NULL',
                'course' => 'VARCHAR(120) NULL',
                'year_of_study' => 'VARCHAR(40) NULL',
                'resume_path' => 'VARCHAR(255) NULL',
                'statement' => 'TEXT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'submitted'",
                'reviewed_by' => 'BIGINT NULL',
                'reviewed_at' => 'DATETIME NULL',
                'notes' => 'TEXT NULL',
            ] + $timestamps,
            'indexes' => [['internship_id'], ['status'], ['email']],
        ],

        'internship_progress' => [
            'columns' => [
                'id' => 'id',
                'application_id' => 'BIGINT NOT NULL',
                'week_no' => 'INT NOT NULL DEFAULT 1',
                'summary' => 'TEXT NULL',
                'file_path' => 'VARCHAR(255) NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'submitted'",
                'mentor_notes' => 'TEXT NULL',
                'submitted_at' => 'DATETIME NOT NULL',
                'reviewed_at' => 'DATETIME NULL',
            ],
            'indexes' => [['application_id']],
        ],

        'innovation_proposals' => [
            'columns' => [
                'id' => 'id',
                'proposal_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'user_id' => 'BIGINT NULL',
                'title' => 'VARCHAR(190) NOT NULL',
                'category' => 'VARCHAR(80) NULL',
                'summary' => 'TEXT NULL',
                'problem_statement' => 'TEXT NULL',
                'solution' => 'TEXT NULL',
                'stage' => "VARCHAR(20) NOT NULL DEFAULT 'idea'",
                'team_size' => 'INT NOT NULL DEFAULT 1',
                'support_required' => 'TEXT NULL',
                'attachment_path' => 'VARCHAR(255) NULL',
                'status' => "VARCHAR(30) NOT NULL DEFAULT 'submitted'",
                'review_notes' => 'TEXT NULL',
                'reviewed_by' => 'BIGINT NULL',
                'reviewed_at' => 'DATETIME NULL',
            ] + $timestamps,
            'indexes' => [['status'], ['category']],
        ],

        'innovation_reviews' => [
            'columns' => [
                'id' => 'id',
                'proposal_id' => 'BIGINT NOT NULL',
                'reviewer_id' => 'BIGINT NULL',
                'score' => 'DECIMAL(5,2) NULL',
                'recommendation' => 'VARCHAR(40) NULL',
                'comments' => 'TEXT NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['proposal_id']],
        ],

        'news' => [
            'columns' => [
                'id' => 'id',
                'title' => 'VARCHAR(190) NOT NULL',
                'slug' => 'VARCHAR(190) NOT NULL UNIQUE',
                'type' => "VARCHAR(30) NOT NULL DEFAULT 'news'",
                'excerpt' => 'VARCHAR(400) NULL',
                'body' => 'TEXT NULL',
                'image_path' => 'VARCHAR(255) NULL',
                'is_featured' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'published'",
                'published_at' => 'DATETIME NULL',
                'author_id' => 'BIGINT NULL',
                'views' => 'INT NOT NULL DEFAULT 0',
            ] + $timestamps,
            'indexes' => [['type'], ['status'], ['published_at'], ['is_featured']],
        ],

        'events' => [
            'columns' => [
                'id' => 'id',
                'title' => 'VARCHAR(190) NOT NULL',
                'slug' => 'VARCHAR(190) NOT NULL UNIQUE',
                'description' => 'TEXT NULL',
                'event_type' => "VARCHAR(40) NOT NULL DEFAULT 'event'",
                'start_at' => 'DATETIME NULL',
                'end_at' => 'DATETIME NULL',
                'venue' => 'VARCHAR(190) NULL',
                'mode' => "VARCHAR(20) NOT NULL DEFAULT 'offline'",
                'registration_link' => 'VARCHAR(255) NULL',
                'fee' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'image_path' => 'VARCHAR(255) NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'published'",
            ] + $timestamps,
            'indexes' => [['status'], ['start_at']],
        ],

        'event_registrations' => [
            'columns' => [
                'id' => 'id',
                'event_id' => 'BIGINT NOT NULL',
                'user_id' => 'BIGINT NULL',
                'registration_no' => 'VARCHAR(40) NOT NULL UNIQUE',
                'name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NOT NULL',
                'institution' => 'VARCHAR(190) NULL',
                'amount' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'currency' => "VARCHAR(3) NOT NULL DEFAULT 'INR'",
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'pending'",
                'razorpay_order_id' => 'VARCHAR(120) NULL',
                'razorpay_payment_id' => 'VARCHAR(120) NULL',
                'payment_ref' => 'VARCHAR(80) NULL',
                'failure_reason' => 'VARCHAR(255) NULL',
                'paid_at' => 'DATETIME NULL',
            ] + $timestamps,
            'indexes' => [['event_id'], ['email'], ['status'], ['razorpay_order_id']],
        ],

        'gallery_albums' => [
            'columns' => [
                'id' => 'id',
                'title' => 'VARCHAR(150) NOT NULL',
                'slug' => 'VARCHAR(150) NOT NULL UNIQUE',
                'description' => 'TEXT NULL',
                'cover_path' => 'VARCHAR(255) NULL',
                'event_date' => 'DATE NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'published'",
            ] + $timestamps,
        ],

        'gallery_items' => [
            'columns' => [
                'id' => 'id',
                'album_id' => 'BIGINT NULL',
                'title' => 'VARCHAR(150) NULL',
                'image_path' => 'VARCHAR(255) NOT NULL',
                'caption' => 'VARCHAR(255) NULL',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['album_id']],
        ],

        'team_members' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(150) NOT NULL',
                'designation' => 'VARCHAR(150) NOT NULL',
                'level' => "VARCHAR(30) NOT NULL DEFAULT 'national'",
                'state_id' => 'BIGINT NULL',
                'district_id' => 'BIGINT NULL',
                'institution_id' => 'BIGINT NULL',
                'bio' => 'TEXT NULL',
                'photo_path' => 'VARCHAR(255) NULL',
                'email' => 'VARCHAR(190) NULL',
                'phone' => 'VARCHAR(20) NULL',
                'social_json' => 'TEXT NULL',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
            'indexes' => [['level'], ['is_active'], ['state_id']],
        ],

        'testimonials' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(150) NOT NULL',
                'role' => 'VARCHAR(150) NULL',
                'quote' => 'TEXT NOT NULL',
                'photo_path' => 'VARCHAR(255) NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => 'DATETIME NOT NULL',
            ],
        ],

        'notifications' => [
            'columns' => [
                'id' => 'id',
                'user_id' => 'BIGINT NULL',
                'title' => 'VARCHAR(190) NOT NULL',
                'message' => 'VARCHAR(1000) NULL',
                'link' => 'VARCHAR(255) NULL',
                'type' => "VARCHAR(20) NOT NULL DEFAULT 'info'",
                'is_read' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['user_id'], ['is_read']],
        ],

        'email_logs' => [
            'columns' => [
                'id' => 'id',
                'recipient' => 'VARCHAR(190) NOT NULL',
                'subject' => 'VARCHAR(190) NOT NULL',
                'status' => 'VARCHAR(20) NOT NULL',
                'error' => 'VARCHAR(500) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['status'], ['created_at']],
        ],

        'email_templates' => [
            'columns' => [
                'id' => 'id',
                'template_key' => 'VARCHAR(80) NOT NULL UNIQUE',
                'name' => 'VARCHAR(150) NOT NULL',
                'subject' => 'VARCHAR(190) NOT NULL',
                'body' => 'TEXT NOT NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ] + $timestamps,
        ],

        'audit_logs' => [
            'columns' => [
                'id' => 'id',
                'user_id' => 'BIGINT NULL',
                'action' => 'VARCHAR(100) NOT NULL',
                'entity_type' => 'VARCHAR(60) NULL',
                'entity_id' => 'BIGINT NULL',
                'details' => 'VARCHAR(2000) NULL',
                'meta' => 'TEXT NULL',
                'ip_address' => 'VARCHAR(45) NULL',
                'user_agent' => 'VARCHAR(255) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['user_id'], ['action'], ['entity_type'], ['created_at']],
        ],

        'finance_entries' => [
            'columns' => [
                'id' => 'id',
                'entry_type' => "VARCHAR(10) NOT NULL DEFAULT 'expense'",
                'category' => 'VARCHAR(60) NOT NULL',
                'title' => 'VARCHAR(190) NOT NULL',
                'amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
                'entry_date' => 'DATE NOT NULL',
                'reference' => 'VARCHAR(120) NULL',
                'notes' => 'TEXT NULL',
                'created_by' => 'BIGINT NULL',
            ] + $timestamps,
            'indexes' => [['entry_type'], ['entry_date']],
        ],

        'system_settings' => [
            'columns' => [
                'id' => 'id',
                'setting_key' => 'VARCHAR(120) NOT NULL UNIQUE',
                'setting_value' => 'TEXT NULL',
                'updated_at' => 'DATETIME NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
        ],

        'contact_messages' => [
            'columns' => [
                'id' => 'id',
                'name' => 'VARCHAR(150) NOT NULL',
                'email' => 'VARCHAR(190) NOT NULL',
                'mobile' => 'VARCHAR(20) NULL',
                'subject' => 'VARCHAR(190) NULL',
                'message' => 'TEXT NOT NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'new'",
                'replied_by' => 'BIGINT NULL',
                'replied_at' => 'DATETIME NULL',
                'ip_address' => 'VARCHAR(45) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['status'], ['created_at']],
        ],

        'newsletter_subscribers' => [
            'columns' => [
                'id' => 'id',
                'email' => 'VARCHAR(190) NOT NULL UNIQUE',
                'name' => 'VARCHAR(150) NULL',
                'status' => "VARCHAR(20) NOT NULL DEFAULT 'subscribed'",
                'token' => 'VARCHAR(64) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
        ],

        'password_resets' => [
            'columns' => [
                'id' => 'id',
                'email' => 'VARCHAR(190) NOT NULL',
                'token_hash' => 'VARCHAR(64) NOT NULL',
                'expires_at' => 'DATETIME NOT NULL',
                'used_at' => 'DATETIME NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['email'], ['token_hash']],
        ],

        'login_attempts' => [
            'columns' => [
                'id' => 'id',
                'identifier' => 'VARCHAR(190) NOT NULL',
                'ip_address' => 'VARCHAR(45) NOT NULL',
                'success' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'reason' => 'VARCHAR(60) NULL',
                'created_at' => 'DATETIME NOT NULL',
            ],
            'indexes' => [['identifier'], ['created_at'], ['ip_address']],
        ],

        'sequences' => [
            'columns' => [
                'scope_key' => 'VARCHAR(80) NOT NULL PRIMARY KEY',
                'value' => 'INT NOT NULL DEFAULT 0',
                'updated_at' => 'DATETIME NULL',
            ],
        ],
    ],
];
