<?php
declare(strict_types=1);

/**
 * Base seed: organisational levels, roles, permissions and role mappings.
 * Safe to run repeatedly.
 */

use Aisu\Core\Database;

$now = now();

$levels = [
    ['National', 'national', 1],
    ['State', 'state', 2],
    ['District', 'district', 3],
    ['Mandal', 'mandal', 4],
    ['Institutional', 'institutional', 5],
    ['Department', 'department', 6],
];
foreach ($levels as [$name, $slug, $order]) {
    if (!Database::value('SELECT id FROM organizational_levels WHERE slug = ?', [$slug])) {
        Database::insert('organizational_levels', [
            'name' => $name, 'slug' => $slug, 'sort_order' => $order,
            'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}

$permissions = [
    ['View dashboard', 'dashboard.view', 'dashboard'],

    ['View membership applications', 'applications.view', 'applications'],
    ['Review membership applications', 'applications.review', 'applications'],

    ['View primary members', 'members.view', 'members'],
    ['Create primary members', 'members.create', 'members'],
    ['Edit primary members', 'members.edit', 'members'],
    ['Delete primary members', 'members.delete', 'members'],

    ['View student members', 'students.view', 'students'],
    ['Manage student members', 'students.manage', 'students'],

    ['View affiliations', 'affiliations.view', 'affiliations'],
    ['Manage affiliations', 'affiliations.manage', 'affiliations'],

    ['View institutions', 'institutions.view', 'institutions'],
    ['Manage institutions', 'institutions.manage', 'institutions'],

    ['Manage states, districts and mandals', 'territories.manage', 'territories'],
    ['Manage departments', 'departments.manage', 'departments'],

    ['View competitions', 'competitions.view', 'competitions'],
    ['Manage competitions', 'competitions.manage', 'competitions'],
    ['Evaluate competition entries', 'competitions.judge', 'competitions'],

    ['Manage quizzes', 'quiz.manage', 'quiz'],

    ['View certificates', 'certificates.view', 'certificates'],
    ['Issue certificates', 'certificates.issue', 'certificates'],
    ['Revoke certificates', 'certificates.revoke', 'certificates'],
    ['Manage certificate templates', 'certificates.templates', 'certificates'],

    ['View complaints', 'complaints.view', 'complaints'],
    ['Respond to complaints', 'complaints.respond', 'complaints'],
    ['Manage petitions', 'petitions.manage', 'petitions'],

    ['View internships', 'internships.view', 'internships'],
    ['Manage internships', 'internships.manage', 'internships'],

    ['View innovation proposals', 'innovation.view', 'innovation'],
    ['Review innovation proposals', 'innovation.review', 'innovation'],

    ['Manage website content', 'content.manage', 'content'],

    ['Manage users', 'users.manage', 'users'],
    ['Manage roles and permissions', 'roles.manage', 'roles'],
    ['Manage settings', 'settings.manage', 'settings'],
    ['View reports', 'reports.view', 'reports'],
    ['Run exports', 'exports.run', 'reports'],
    ['View audit logs', 'audit.view', 'settings'],

    ['Manage contact messages', 'messages.manage', 'content'],
    ['Manage newsletter subscribers', 'subscribers.manage', 'content'],
];

$states = [
    ['Andhra Pradesh', 'AP', 'South'], ['Arunachal Pradesh', 'AR', 'North East'], ['Assam', 'AS', 'North East'],
    ['Bihar', 'BR', 'East'], ['Chhattisgarh', 'CG', 'Central'], ['Goa', 'GA', 'West'],
    ['Gujarat', 'GJ', 'West'], ['Haryana', 'HR', 'North'], ['Himachal Pradesh', 'HP', 'North'],
    ['Jharkhand', 'JH', 'East'], ['Karnataka', 'KA', 'South'], ['Kerala', 'KL', 'South'],
    ['Madhya Pradesh', 'MP', 'Central'], ['Maharashtra', 'MH', 'West'], ['Manipur', 'MN', 'North East'],
    ['Meghalaya', 'ML', 'North East'], ['Mizoram', 'MZ', 'North East'], ['Nagaland', 'NL', 'North East'],
    ['Odisha', 'OD', 'East'], ['Punjab', 'PB', 'North'], ['Rajasthan', 'RJ', 'North'],
    ['Sikkim', 'SK', 'North East'], ['Tamil Nadu', 'TN', 'South'], ['Telangana', 'TS', 'South'],
    ['Tripura', 'TR', 'North East'], ['Uttar Pradesh', 'UP', 'North'], ['Uttarakhand', 'UK', 'North'],
    ['West Bengal', 'WB', 'East'],
    ['Andaman and Nicobar Islands', 'AN', 'Union Territory'], ['Chandigarh', 'CH', 'Union Territory'],
    ['Dadra and Nagar Haveli and Daman and Diu', 'DH', 'Union Territory'], ['Delhi', 'DL', 'Union Territory'],
    ['Jammu and Kashmir', 'JK', 'Union Territory'], ['Ladakh', 'LA', 'Union Territory'],
    ['Lakshadweep', 'LD', 'Union Territory'], ['Puducherry', 'PY', 'Union Territory'],
];
foreach ($states as [$stateName, $stateCode, $region]) {
    if (!Database::value('SELECT id FROM states WHERE code = ?', [$stateCode])) {
        Database::insert('states', [
            'name' => $stateName, 'code' => $stateCode, 'region' => $region,
            'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}

$districts = [
    ['AP', ['Visakhapatnam', 'Guntur', 'Krishna']], ['AS', ['Kamrup Metropolitan', 'Dibrugarh']],
    ['BR', ['Patna', 'Gaya']], ['CG', ['Raipur', 'Bilaspur']], ['DL', ['New Delhi', 'North Delhi']],
    ['GJ', ['Ahmedabad', 'Surat']], ['HR', ['Gurugram', 'Faridabad']], ['JH', ['Ranchi', 'Dhanbad']],
    ['KA', ['Bengaluru Urban', 'Mysuru']], ['KL', ['Ernakulam', 'Thiruvananthapuram']],
    ['MP', ['Bhopal', 'Indore']], ['MH', ['Mumbai Suburban', 'Pune', 'Nagpur']],
    ['OD', ['Khordha', 'Cuttack']], ['PB', ['Ludhiana', 'Amritsar']], ['RJ', ['Jaipur', 'Jodhpur']],
    ['TN', ['Chennai', 'Coimbatore', 'Madurai']], ['TS', ['Hyderabad', 'Warangal']],
    ['UP', ['Lucknow', 'Kanpur Nagar', 'Varanasi', 'Prayagraj']], ['UK', ['Dehradun', 'Haridwar']],
    ['WB', ['Kolkata', 'Howrah']],
];
foreach ($districts as [$stateCode, $names]) {
    $stateId = Database::value('SELECT id FROM states WHERE code = ?', [$stateCode]);
    if (!$stateId) {
        continue;
    }
    foreach ($names as $districtName) {
        $exists = Database::value('SELECT id FROM districts WHERE state_id = ? AND name = ?', [(int) $stateId, $districtName]);
        if (!$exists) {
            Database::insert('districts', [
                'state_id' => (int) $stateId, 'name' => $districtName, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}

$permissionIds = [];
foreach ($permissions as [$name, $slug, $module]) {
    $id = Database::value('SELECT id FROM permissions WHERE slug = ?', [$slug]);
    if (!$id) {
        $id = Database::insert('permissions', [
            'name' => $name, 'slug' => $slug, 'module' => $module,
            'description' => null, 'created_at' => $now,
        ]);
    }
    $permissionIds[$slug] = (int) $id;
}

$roleDefinitions = [
    ['National Administrator', 'national-administrator', 'national', 1, [], 'Full access to every module.'],
    ['National Office', 'national-office', 'national', 0, array_keys($permissionIds), 'National secretariat staff.'],
    ['State President', 'state-president', 'state', 0, [
        'dashboard.view', 'applications.view', 'applications.review', 'members.view', 'members.create',
        'members.edit', 'students.view', 'students.manage', 'affiliations.view', 'affiliations.manage',
        'institutions.view', 'institutions.manage', 'competitions.view', 'complaints.view',
        'complaints.respond', 'internships.view', 'innovation.view', 'reports.view', 'exports.run',
        'certificates.view',
    ], 'State-level leadership.'],
    ['District President', 'district-president', 'district', 0, [
        'dashboard.view', 'applications.view', 'members.view', 'students.view', 'institutions.view',
        'competitions.view', 'complaints.view', 'complaints.respond', 'reports.view', 'exports.run',
    ], 'District-level leadership.'],
    ['Mandal President', 'mandal-president', 'mandal', 0, [
        'dashboard.view', 'applications.view', 'members.view', 'students.view', 'institutions.view',
        'complaints.view',
    ], 'Mandal-level leadership.'],
    ['Institution Coordinator', 'institution-coordinator', 'institutional', 0, [
        'dashboard.view', 'applications.view', 'members.view', 'students.view', 'institutions.view',
        'competitions.view',
    ], 'Campus coordination.'],
    ['Department Officer', 'department-officer', 'department', 0, [
        'dashboard.view', 'applications.view', 'applications.review', 'members.view', 'students.view',
        'complaints.view', 'complaints.respond', 'reports.view', 'exports.run',
    ], 'Department staff accounts.'],
];

foreach ($roleDefinitions as [$name, $slug, $level, $isSuper, $granted, $description]) {
    $roleId = Database::value('SELECT id FROM roles WHERE slug = ?', [$slug]);
    if (!$roleId) {
        $roleId = Database::insert('roles', [
            'name' => $name, 'slug' => $slug, 'level' => $level, 'is_super' => $isSuper,
            'description' => $description, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    foreach ($granted as $permissionSlug) {
        if (!isset($permissionIds[$permissionSlug])) {
            continue;
        }
        $exists = Database::value(
            'SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?',
            [(int) $roleId, $permissionIds[$permissionSlug]]
        );
        if (!$exists) {
            Database::insert('role_permissions', [
                'role_id' => (int) $roleId,
                'permission_id' => $permissionIds[$permissionSlug],
            ]);
        }
    }
}

echo "Base roles and permissions seeded.\n";
