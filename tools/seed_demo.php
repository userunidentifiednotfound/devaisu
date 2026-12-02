<?php
declare(strict_types=1);

/**
 * DEMO DATA — clearly marked, safe to skip.
 *
 * Loaded by tools/install.php --demo. Inserts sample members, competitions,
 * quiz questions, certificates, complaints, content and programmes so the
 * portal can be evaluated. Every record is fictional.
 */

use Aisu\Core\Database;
use Aisu\Core\IdGenerator;

$now = now();
$today = date('Y-m-d');

function demo_exists(string $table, array $where): bool
{
    $clauses = [];
    $params = [];
    foreach ($where as $column => $value) {
        $clauses[] = $column . ' = ?';
        $params[] = $value;
    }
    return (bool) Database::value(
        'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . implode(' AND ', $clauses),
        $params
    );
}

Database::transaction(static function () use ($now, $today): void {
    $delhi = (int) Database::value('SELECT id FROM states WHERE code = ?', ['DL']);
    $maharashtra = (int) Database::value('SELECT id FROM states WHERE code = ?', ['MH']);
    $up = (int) Database::value('SELECT id FROM states WHERE code = ?', ['UP']);
    $delhiDistrict = (int) Database::value('SELECT id FROM districts WHERE state_id = ? LIMIT 1', [$delhi]);

    // Settings / content ------------------------------------------------
    $settings = [
        'site.name' => 'All India Students Union',
        'site.short_name' => 'AISU4India',
        'site.tagline' => 'Students First. Nation Always.',
        'site.email' => 'info@aisu4india.org',
        'site.phone' => '+91 11 4000 2026',
        'site.address' => 'AISU National Office, 14 Janpath, New Delhi 110001',
        'membership.primary_fee' => '100',
        'membership.student_fee' => '50',
        'membership.validity_years' => '3',
        'certificate.signatory' => 'Ananya Rao',
        'certificate.signatory_title' => 'National President',
        'demo.mode' => '1',
    ];
    foreach ($settings as $key => $value) {
        if (!Database::value('SELECT id FROM system_settings WHERE setting_key = ?', [$key])) {
            Database::insert('system_settings', [
                'setting_key' => $key, 'setting_value' => $value,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // E-mail templates --------------------------------------------------
    $templates = [
        ['account_activation', 'Account activation', 'Activate your AISU4India account',
            '<p>Dear {{Name}},</p><p>Click the link below to activate your account. It expires in 24 hours.</p><p><a href="{{Link}}">Activate my account</a></p>'],
        ['password_reset', 'Password reset', 'Reset your AISU4India password',
            '<p>Dear {{Name}},</p><p><a href="{{Link}}">Choose a new password</a>. The link expires in 60 minutes.</p>'],
        ['application_received', 'Application received', 'Application received — {{ApplicationNo}}',
            '<p>Dear {{Name}},</p><p>Your application <strong>{{ApplicationNo}}</strong> has been received.</p>'],
        ['application_approved', 'Application approved', 'Membership approved — {{MembershipNo}}',
            '<p>Dear {{Name}},</p><p>Your membership number is <strong>{{MembershipNo}}</strong>, valid until {{ValidUntil}}.</p><p>{{Activation}}</p>'],
        ['application_status', 'Application status changed', 'Application update — {{ApplicationNo}}',
            '<p>Dear {{Name}},</p><p>Your application is now <strong>{{Status}}</strong>.</p>{{Notes}}'],
        ['affiliation_received', 'Affiliation received', 'Affiliation request received — {{ApplicationNo}}',
            '<p>Your affiliation request <strong>{{ApplicationNo}}</strong> has been received.</p>'],
        ['innovation_received', 'Innovation proposal received', 'Innovation proposal received — {{ProposalNo}}',
            '<p>Dear {{Name}},</p><p>Your proposal <strong>{{Title}}</strong> ({{ProposalNo}}) is under review.</p>'],
        ['internship_received', 'Internship application received', 'Internship application — {{ApplicationNo}}',
            '<p>Dear {{Name}},</p><p>Your application for {{Internship}} has been received.</p>'],
        ['complaint_received', 'Complaint registered', 'Complaint registered — {{Reference}}',
            '<p>Your complaint <strong>{{Reference}}</strong> has been registered confidentially.</p>'],
        ['complaint_update', 'Complaint status changed', 'Complaint update — {{Reference}}',
            '<p>Your complaint <strong>{{Reference}}</strong> is now <strong>{{Status}}</strong>.</p>{{Note}}{{Resolution}}'],
        ['certificate_issued', 'Certificate issued', 'Your certificate — {{CertificateNo}}',
            '<p>Dear {{Name}},</p><p>Your certificate for <strong>{{Programme}}</strong> is ready.</p><p><a href="{{Link}}">Download certificate</a></p>'],
        ['competition_registered', 'Competition registration', 'Registration confirmed — {{RegistrationNo}}',
            '<p>Dear {{Name}},</p><p>You are registered for <strong>{{Competition}}</strong>. Registration number: <strong>{{RegistrationNo}}</strong>.</p>'],
        ['membership_renewed', 'Membership renewed', 'Membership renewed — {{MembershipNo}}',
            '<p>Your membership <strong>{{MembershipNo}}</strong> is renewed until {{ValidUntil}}.</p>'],
    ];
    foreach ($templates as [$key, $name, $subject, $body]) {
        if (!demo_exists('email_templates', ['template_key' => $key])) {
            Database::insert('email_templates', [
                'template_key' => $key, 'name' => $name, 'subject' => $subject,
                'body' => $body, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // Certificate template -------------------------------------------------
    if (!Database::fetch('SELECT id FROM certificate_templates LIMIT 1')) {
        Database::insert('certificate_templates', [
            'name' => 'Classic AISU certificate',
            'slug' => 'classic',
            'body_html' => '<p>This is to certify that <strong>{{ParticipantName}}</strong> has been awarded this {{CertificateType}} certificate for participating in <strong>{{ProgramName}}</strong> on {{IssueDate}}.</p>',
            'orientation' => 'landscape',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    // Team -----------------------------------------------------------------
    $team = [
        ['Ananya Rao', 'National President', 'national', null, 'Elected national president with a background in public policy and student welfare.'],
        ['Vikram Nair', 'National General Secretary', 'national', null, 'Oversees the national secretariat, membership operations and compliance.'],
        ['Fatima Sheikh', 'National Treasurer', 'national', null, 'Responsible for financial governance, budgets and audit readiness.'],
        ['Arjun Deshmukh', 'State President, Maharashtra', 'state', $maharashtra, 'Leads the Maharashtra state unit and its district committees.'],
        ['Neha Verma', 'State President, Delhi', 'state', $delhi, 'Leads the Delhi state unit and campus coordination.'],
        ['Rahul Yadav', 'State President, Uttar Pradesh', 'state', $up, 'Leads the Uttar Pradesh state unit across 75 districts.'],
        ['Meera Iyer', 'National Coordinator, Innovation Cell', 'national', null, 'Runs the innovation review process and mentor network.'],
        ['Sahil Khan', 'National Coordinator, Internships', 'national', null, 'Manages internship partnerships and intern progress reviews.'],
    ];
    foreach ($team as $index => [$name, $designation, $level, $stateId, $bio]) {
        if (!demo_exists('team_members', ['name' => $name])) {
            Database::insert('team_members', [
                'name' => $name, 'designation' => $designation, 'level' => $level,
                'state_id' => $stateId, 'bio' => $bio, 'sort_order' => $index + 1,
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // News -------------------------------------------------------------------
    $news = [
        ['National membership drive opens for 2026', 'announcement', 'Membership applications are open across all states and union territories, with a three-year validity and a verifiable membership number.'],
        ['AISU announces National Essay Competition 2026', 'competition', 'The 2026 national essay competition invites entries on federalism, education and employment. Registration is free for members.'],
        ['State units complete district committee formation', 'news', 'District committees have been constituted in 120 districts, with role history recorded for every office bearer.'],
        ['Innovation Cell selects six student prototypes', 'achievement', 'Six student-led prototypes move to the pilot stage with mentorship from partner institutions.'],
        ['Advisory on student safety during campus events', 'press_release', 'AISU issues guidance to institutional coordinators on safety, consent and reporting for campus events.'],
    ];
    foreach ($news as $index => [$title, $type, $excerpt]) {
        $slug = str_slug($title);
        if (!demo_exists('news', ['slug' => $slug])) {
            Database::insert('news', [
                'title' => $title, 'slug' => $slug, 'type' => $type, 'excerpt' => $excerpt,
                'body' => $excerpt . "\n\nThis is demo content supplied with the platform so that every page can be evaluated. Replace it from Admin → News.",
                'is_featured' => $index === 0 ? 1 : 0, 'status' => 'published',
                'published_at' => date('Y-m-d H:i:s', strtotime('-' . ($index + 1) . ' days')),
                'views' => 40 + ($index * 13), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // Events -------------------------------------------------------------
    $events = [
        ['National Student Convention 2026', 'conference', '+18 days', 'New Delhi', 'Constitution Club of India', 499],
        ['Campus safety workshop', 'workshop', '+32 days', 'Online', null, 0],
        ['Innovation demo day', 'programme', '+47 days', 'Pune', 'Savitribai Phule University', 0],
    ];
    foreach ($events as [$title, $type, $offset, $venue, $place, $fee]) {
        if (!demo_exists('events', ['title' => $title])) {
            Database::insert('events', [
                'title' => $title, 'slug' => str_slug($title), 'event_type' => $type,
                'description' => 'Demo event listing. Update the schedule and venue from Admin → Events.',
                'start_at' => date('Y-m-d 10:00:00', strtotime($offset)),
                'end_at' => date('Y-m-d 16:00:00', strtotime($offset)),
                'venue' => $place ?: $venue, 'mode' => $type === 'workshop' ? 'online' : 'offline',
                'fee' => $fee, 'status' => 'published', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // Competitions ---------------------------------------------------------
    $competitions = [
        ['National Essay Competition 2026', 'ESSAY', 'Essay', '+10 days', '+40 days', 'online', 0, 'Write 1,500–2,000 words on “Federalism and the Indian student”. Judged on argument, evidence and originality.'],
        ['All India Student Quiz 2026', 'QUIZ', 'Quiz', '+5 days', '+25 days', 'online', 0, 'A timed 20-question quiz on Indian polity, economy and current affairs. Server-timed with logged attempts.'],
        ['Campus Innovation Challenge', 'INNOV', 'Innovation', '+20 days', '+60 days', 'hybrid', 250, 'Present a working prototype or detailed plan addressing a campus or community problem. Shortlisted teams present in Pune.'],
    ];
    foreach ($competitions as [$title, $code, $category, $start, $end, $mode, $fee, $description]) {
        $slug = str_slug($title);
        if (!demo_exists('competitions', ['slug' => $slug])) {
            $id = Database::insert('competitions', [
                'title' => $title, 'slug' => $slug, 'program_code' => $code, 'category' => $category,
                'description' => $description,
                'rules' => "Entries must be original. Plagiarism results in disqualification. Decisions of the evaluation panel are final and recorded in the system.",
                'eligibility' => 'Open to students enrolled in a recognised Indian institution. AISU membership is recommended but not required to register.',
                'start_date' => date('Y-m-d', strtotime($start)),
                'end_date' => date('Y-m-d', strtotime($end)),
                'registration_deadline' => date('Y-m-d 23:59:59', strtotime($start)),
                'mode' => $mode, 'fee' => $fee, 'max_participants' => 500,
                'status' => 'published', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $competitionIds[$code] = $id;
        } else {
            $competitionIds[$code] = (int) Database::value('SELECT id FROM competitions WHERE slug = ?', [$slug]);
        }
    }

    // Finance (demo) -------------------------------------------------------
    $finance = [
        ['income', 'membership', 'Membership fee collections (state units)', 25000, '-20 days', 'HQ-2026-001'],
        ['income', 'sponsorship', 'Sponsorship for National Student Convention', 50000, '-12 days', 'SPN-2026-03'],
        ['expense', 'office', 'National office rent', 18000, '-10 days', 'RENT-2026-10'],
        ['expense', 'travel', 'State coordinators meeting travel', 6500, '-5 days', 'TRV-2026-14'],
    ];
    foreach ($finance as [$type, $category, $title, $amount, $offset, $reference]) {
        if (!demo_exists('finance_entries', ['title' => $title])) {
            Database::insert('finance_entries', [
                'entry_type' => $type, 'category' => $category, 'title' => $title,
                'amount' => $amount, 'entry_date' => date('Y-m-d', strtotime($offset)),
                'reference' => $reference, 'notes' => 'Demo finance record — replace from Admin → Finance.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // Quiz questions -------------------------------------------------------
    $questions = [
        ['Which article of the Constitution guarantees equality before the law?', 'Article 12', 'Article 14', 'Article 19', 'Article 21', 'B', 'Article 14 guarantees equality before the law and equal protection of the laws.'],
        ['Which body conducts elections to Parliament and State Legislatures?', 'NITI Aayog', 'Election Commission of India', 'Union Public Service Commission', 'Finance Commission', 'B', 'The Election Commission of India is a constitutional body under Article 324.'],
        ['What does the Fundamental Duties chapter of the Constitution contain?', '10 duties', '11 duties', '9 duties', '12 duties', 'B', 'Article 51A lists eleven Fundamental Duties.'],
        ['Which schedule of the Constitution deals with anti-defection?', 'Ninth Schedule', 'Tenth Schedule', 'Eleventh Schedule', 'Twelfth Schedule', 'B', 'The Tenth Schedule contains the anti-defection provisions.'],
        ['The Right to Education was inserted by which amendment?', '42nd Amendment', '73rd Amendment', '86th Amendment', '101st Amendment', 'C', 'The 86th Amendment inserted Article 21A.'],
        ['Which institution prepares the Economic Survey?', 'Reserve Bank of India', 'Ministry of Finance', 'NITI Aayog', 'SEBI', 'B', 'The Economic Survey is prepared by the Department of Economic Affairs.'],
        ['What is the tenure of a Rajya Sabha member?', '4 years', '5 years', '6 years', '3 years', 'C', 'Rajya Sabha members serve six-year terms, with one-third retiring every two years.'],
        ['Which is India’s apex court for consumer disputes?', 'District Commission', 'State Commission', 'National Commission', 'High Court', 'C', 'The National Consumer Disputes Redressal Commission is the apex body.'],
        ['Which of these is a Directive Principle of State Policy?', 'Right to property', 'Equal pay for equal work', 'Freedom of speech', 'Right to life', 'B', 'Equal pay for equal work appears in Article 39(d).'],
        ['The Goods and Services Tax Council is constituted under which article?', 'Article 279A', 'Article 280', 'Article 263', 'Article 246A', 'A', 'Article 279A established the GST Council.'],
    ];
    $quizCompetitionId = $competitionIds['QUIZ'] ?? null;
    foreach ($questions as $index => [$question, $a, $b, $c, $d, $correct, $explanation]) {
        if (!demo_exists('quiz_questions', ['question' => $question])) {
            Database::insert('quiz_questions', [
                'competition_id' => $quizCompetitionId,
                'question' => $question, 'option_a' => $a, 'option_b' => $b, 'option_c' => $c, 'option_d' => $d,
                'correct_option' => $correct, 'marks' => 1, 'explanation' => $explanation,
                'difficulty' => $index % 3 === 0 ? 'easy' : ($index % 3 === 1 ? 'medium' : 'hard'),
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // Quiz room ------------------------------------------------------------
    if (!demo_exists('quiz_rooms', ['code' => 'AISU2026'])) {
        Database::insert('quiz_rooms', [
            'name' => 'All India Student Quiz — Round 1', 'code' => 'AISU2026',
            'competition_id' => $quizCompetitionId, 'question_count' => 10,
            'duration_seconds' => 600, 'status' => 'open',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    // Internships ----------------------------------------------------------
    $internships = [
        ['Research & Policy Internship', 'research', 'Six-week remote internship assisting the national research desk with briefs and data analysis.'],
        ['Communications & Design Internship', 'communications', 'Eight-week internship supporting campaigns, social media and design across state units.'],
    ];
    foreach ($internships as [$title, $department, $description]) {
        if (!demo_exists('internships', ['slug' => str_slug($title)])) {
            Database::insert('internships', [
                'title' => $title, 'slug' => str_slug($title), 'department' => $department,
                'description' => $description,
                'eligibility' => 'Students in the final two years of an undergraduate or postgraduate programme.',
                'duration' => '6–8 weeks', 'mode' => 'remote', 'location' => 'Remote',
                'seats' => 5, 'stipend' => 'Certificate + honorarium on completion',
                'application_deadline' => date('Y-m-d', strtotime('+30 days')),
                'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // Testimonials ---------------------------------------------------------
    $testimonials = [
        ['Priya Sharma', 'Primary Member, Delhi', 'The membership process was transparent. I could track every step and my certificate verified instantly.'],
        ['Aditya Menon', 'Student Member, Kerala', 'The quiz portal was properly timed and the result was published with a clear breakdown.'],
        ['Zoya Ahmed', 'Intern, Communications', 'Weekly written feedback from my mentor made the internship genuinely useful.'],
    ];
    foreach ($testimonials as $index => [$name, $role, $quote]) {
        if (!demo_exists('testimonials', ['name' => $name])) {
            Database::insert('testimonials', [
                'name' => $name, 'role' => $role, 'quote' => $quote,
                'is_active' => 1, 'sort_order' => $index + 1, 'created_at' => $now,
            ]);
        }
    }

    // Gallery --------------------------------------------------------------
    if (!demo_exists('gallery_albums', ['slug' => 'national-convention'])) {
        $albumId = Database::insert('gallery_albums', [
            'title' => 'National Student Convention', 'slug' => 'national-convention',
            'description' => 'Demo album — replace these placeholders with event photographs from Admin → Gallery.',
            'event_date' => date('Y-m-d', strtotime('-45 days')), 'status' => 'published',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach (['Opening session', 'Delegate discussion', 'Award ceremony', 'Closing address'] as $index => $caption) {
            Database::insert('gallery_items', [
                'album_id' => $albumId, 'title' => $caption, 'image_path' => 'placeholder.svg',
                'caption' => $caption, 'sort_order' => $index, 'created_at' => $now,
            ]);
        }
    }

    // Members and memberships ---------------------------------------------
    $members = [
        ['Rohit Kumar', 'rohit.kumar@example.com', '9812345670', 'AISU', $delhi, 'DL'],
        ['Sneha Patil', 'sneha.patil@example.com', '9823456781', 'AISU', $maharashtra, 'MH'],
        ['Imran Ali', 'imran.ali@example.com', '9834567892', 'AISU', $up, 'UP'],
    ];
    foreach ($members as [$name, $email, $mobile, $prefix, $stateId, $code]) {
        if (!demo_exists('primary_memberships', ['email' => $email])) {
            $number = IdGenerator::primaryMembership($code);
            $userId = Database::value('SELECT id FROM users WHERE LOWER(email) = ?', [$email]);
            if (!$userId) {
                $userId = Database::insert('users', [
                    'user_type' => 'primary', 'name' => $name, 'email' => $email, 'mobile' => $mobile,
                    'password_hash' => password_hash('Demo@12345', PASSWORD_DEFAULT),
                    'member_code' => $number, 'status' => 'active', 'state_id' => $stateId,
                    'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            Database::insert('primary_memberships', [
                'membership_no' => $number, 'user_id' => (int) $userId, 'full_name' => $name,
                'email' => $email, 'mobile' => $mobile, 'state_id' => $stateId,
                'designation' => 'Member', 'joined_on' => $today,
                'valid_from' => $today, 'valid_until' => date('Y-m-d', strtotime('+3 years')),
                'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
    if (!demo_exists('student_memberships', ['email' => 'kavya.reddy@example.com'])) {
        $number = IdGenerator::studentMembership('TS');
        Database::insert('student_memberships', [
            'membership_no' => $number, 'full_name' => 'Kavya Reddy',
            'email' => 'kavya.reddy@example.com', 'mobile' => '9845678903',
            'state_id' => (int) Database::value('SELECT id FROM states WHERE code = ?', ['TS']),
            'course' => 'B.A. Political Science', 'year_of_study' => '2nd year',
            'valid_from' => $today, 'valid_until' => date('Y-m-d', strtotime('+1 year')),
            'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    // Pending applications --------------------------------------------------
    if (!demo_exists('member_applications', ['email' => 'pending.applicant@example.com'])) {
        Database::insert('member_applications', [
            'application_no' => IdGenerator::next('AISUAPP', 'DL', 6),
            'membership_type' => 'primary',
            'full_name' => 'Pending Applicant', 'father_name' => 'Demo Father',
            'dob' => '2004-05-12', 'gender' => 'female', 'category' => 'General',
            'email' => 'pending.applicant@example.com', 'mobile' => '9856789014',
            'address' => 'Demo address, New Delhi', 'state_id' => $delhi, 'district_id' => $delhiDistrict ?: null,
            'institution_name' => 'Demo University', 'course' => 'B.Com',
            'year_of_study' => '3rd year', 'position_interested' => 'District coordinator',
            'motivation' => 'Demo application used to show the review workflow.',
            'status' => 'submitted', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    // Certificates -----------------------------------------------------------
    if (!demo_exists('certificates', ['recipient_email' => 'rohit.kumar@example.com'])) {
        foreach ([['Participation', 'National Essay Competition 2026', 'ESSAY'], ['Merit', 'All India Student Quiz 2026', 'QUIZ']] as $index => [$type, $program, $code]) {
            $number = IdGenerator::certificate($code);
            Database::insert('certificates', [
                'certificate_no' => $number, 'certificate_type' => $type, 'program_name' => $program,
                'program_code' => $code, 'recipient_name' => 'Rohit Kumar',
                'recipient_email' => 'rohit.kumar@example.com',
                'issue_date' => date('Y-m-d', strtotime('-' . (5 + $index) . ' days')),
                'status' => 'issued',
                'verification_code' => strtoupper(substr(bin2hex(random_bytes(6)), 0, 10)),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    // Complaints -------------------------------------------------------------
    if (!demo_exists('complaints', ['complainant_email' => 'priya.sharma@example.com'])) {
        Database::insert('complaints', [
            'reference_no' => IdGenerator::reference('AISU', 6),
            'category' => 'facility', 'subject' => 'Demo complaint: library access hours',
            'description' => 'This is a demo complaint created with the sample data so that the triage interface can be evaluated. It contains no real personal information.',
            'is_anonymous' => 0, 'complainant_name' => 'Priya Sharma',
            'complainant_email' => 'priya.sharma@example.com', 'complainant_mobile' => '9867890125',
            'state_id' => $delhi, 'institution_name' => 'Demo College',
            'status' => 'open', 'priority' => 'normal', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    // Innovation -------------------------------------------------------------
    if (!demo_exists('innovation_proposals', ['title' => 'Demo: low-cost campus water monitor'])) {
        Database::insert('innovation_proposals', [
            'proposal_no' => IdGenerator::innovation(),
            'title' => 'Demo: low-cost campus water monitor',
            'category' => 'Environment', 'summary' => 'A demo proposal showing the review pipeline for the innovation cell.',
            'problem_statement' => 'Demo problem statement describing water wastage in campus hostels and the absence of real-time monitoring.',
            'solution' => 'Demo solution describing a low-cost sensor and dashboard that alerts facility staff when consumption spikes.',
            'stage' => 'prototype', 'team_size' => 3, 'status' => 'under_review',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
});

echo "Demo data seeded (marked with demo.mode=1).\n";
