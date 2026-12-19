-- ============================================================================
-- QuizWiz Users Table & Duplicate Email Check Migration
-- Run Step 1 FIRST to inspect any existing duplicate emails before adding
-- the UNIQUE constraint. Do NOT delete any data without manual review.
-- ============================================================================

-- STEP 1: Find existing duplicate emails (case-insensitive / whitespace-trimmed)
-- Run this only if the `users` table already exists:
SELECT
    LOWER(TRIM(email)) AS normalized_email,
    COUNT(*) AS duplicate_count,
    GROUP_CONCAT(id ORDER BY id ASC) AS user_ids
FROM users
GROUP BY LOWER(TRIM(email))
HAVING COUNT(*) > 1;

-- STEP 2: Create `users` table with UNIQUE constraint on normalized `email`
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NULL DEFAULT NULL,
    phone VARCHAR(30) NULL DEFAULT NULL,
    school VARCHAR(200) NULL DEFAULT NULL,
    student_class VARCHAR(50) NULL DEFAULT NULL,
    competition_group VARCHAR(100) NULL DEFAULT NULL,
    verification_token CHAR(64) NULL DEFAULT NULL,
    email_verified_at DATETIME NULL DEFAULT NULL,
    created_ip VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_users_email (email),
    KEY idx_users_verification_token (verification_token),
    KEY idx_users_phone (phone),
    KEY idx_users_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- STEP 3: If `users` already existed without the UNIQUE constraint,
-- normalize emails (after resolving duplicates from Step 1) and add constraint:
-- UPDATE users SET email = LOWER(TRIM(email));
-- ALTER TABLE users ADD CONSTRAINT uniq_users_email UNIQUE (email);
