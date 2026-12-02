-- AISU4India: create a super-administrator account
-- Run AFTER importing database/schema.sql (and ideally after seed_base.php).
-- Password: Aisu@2026   (change it immediately after first login)
-- Idempotent: safe to run more than once.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Ensure the super-admin role exists (is_super = 1 bypasses all permission checks).
INSERT INTO `roles` (`name`, `slug`, `level`, `is_super`, `description`, `created_at`, `updated_at`)
SELECT 'National Administrator', 'national-administrator', 'national', 1, 'Full access to every module.', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `slug` = 'national-administrator');

-- 2. Create the admin user if it does not already exist.
INSERT INTO `users`
  (`user_type`, `name`, `email`, `password_hash`, `status`, `email_verified_at`, `created_at`, `updated_at`)
SELECT 'admin', 'AISU Super Admin', 'admin@aisu4india.org',
       '$2y$12$q7RzPW7tkh1hWGWP8yA16eLvZoeLSRn/OSJpuBnmc4rfCzLYjRC32',
       'active', NOW(), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'admin@aisu4india.org');

-- 3. Assign the super-admin role to that user (only if not already assigned).
INSERT INTO `user_roles` (`user_id`, `role_id`, `assigned_at`, `is_active`)
SELECT u.id, r.id, NOW(), 1
FROM `users` u
CROSS JOIN `roles` r
WHERE u.email = 'admin@aisu4india.org'
  AND r.slug = 'national-administrator'
  AND NOT EXISTS (
        SELECT 1 FROM `user_roles` ur
        WHERE ur.user_id = u.id AND ur.role_id = r.id
  );

SET FOREIGN_KEY_CHECKS = 1;

-- Verify:
SELECT u.id, u.email, u.status, r.slug, r.is_super
FROM users u
JOIN user_roles ur ON ur.user_id = u.id
JOIN roles r ON r.id = ur.role_id
WHERE u.email = 'admin@aisu4india.org';
