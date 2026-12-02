SET NAMES utf8mb4;
-- Run once against an existing StudentPerks KG database.
-- Adds student profiles (onboarding pop-up), interests, and benefit reviews.
USE studentperks_kg;

CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INT UNSIGNED PRIMARY KEY,
    university VARCHAR(150) NOT NULL,
    study_year ENUM('1', '2', '3', '4', '5', 'masters', 'phd') NOT NULL,
    field_of_study ENUM('software', 'data', 'design', 'business', 'engineering', 'health', 'social', 'languages', 'other') NOT NULL,
    preferred_types SET('free', 'discounted', 'premium', 'trial', 'event') NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_profiles_field (field_of_study),
    CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_interests (
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, category_id),
    CONSTRAINT fk_interest_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_interest_category FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS benefit_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    benefit_id INT UNSIGNED NOT NULL,
    experience ENUM('taken', 'planning') NOT NULL,
    rating TINYINT UNSIGNED NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_user_benefit (user_id, benefit_id),
    INDEX idx_reviews_benefit (benefit_id, created_at),
    CONSTRAINT chk_review_rating CHECK (rating IS NULL OR rating BETWEEN 1 AND 5),
    CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_review_benefit FOREIGN KEY (benefit_id) REFERENCES benefits(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
