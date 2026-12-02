SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS studentperks_kg
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE studentperks_kg;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    expiry_email_notifications TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS benefits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    provider VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    benefit_type ENUM('free', 'discounted', 'premium', 'trial', 'event') NOT NULL,
    eligibility_requirements TEXT NOT NULL,
    kyrgyzstan_status ENUM('confirmed', 'needs_verification', 'not_available') NOT NULL DEFAULT 'needs_verification',
    verification_requirements TEXT NOT NULL,
    claiming_instructions TEXT NOT NULL,
    official_url VARCHAR(500) NOT NULL,
    logo_url VARCHAR(500) NULL,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    verification_date DATE NULL,
    expiration_date DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_benefits_category FOREIGN KEY (category_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_benefits_category (category_id),
    INDEX idx_benefits_type (benefit_type),
    INDEX idx_benefits_status (kyrgyzstan_status),
    INDEX idx_benefits_featured (featured),
    FULLTEXT KEY ft_benefits_search (title, provider, description)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS saved_benefits (
    user_id INT UNSIGNED NOT NULL,
    benefit_id INT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, benefit_id),
    CONSTRAINT fk_saved_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_saved_benefit FOREIGN KEY (benefit_id) REFERENCES benefits(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_registrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    benefit_id INT UNSIGNED NOT NULL,
    started_on DATE NOT NULL,
    ends_on DATE NULL,
    reminder_sent_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_registration (user_id, benefit_id),
    INDEX idx_registration_expiry (ends_on, reminder_sent_at),
    CONSTRAINT fk_registration_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_registration_benefit FOREIGN KEY (benefit_id) REFERENCES benefits(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS benefit_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    benefit_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    reason VARCHAR(255) NOT NULL,
    status ENUM('open', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_benefit FOREIGN KEY (benefit_id) REFERENCES benefits(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_reports_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS benefit_submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    submission_type ENUM('suggestion', 'complaint') NOT NULL,
    title VARCHAR(180) NULL,
    provider VARCHAR(120) NULL,
    category_id INT UNSIGNED NULL,
    benefit_type ENUM('free', 'discounted', 'premium', 'trial', 'event') NULL,
    benefit_id INT UNSIGNED NULL,
    description TEXT NOT NULL,
    official_url VARCHAR(500) NULL,
    status ENUM('pending', 'reviewing', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_submission_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_submission_category FOREIGN KEY (category_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_submission_benefit FOREIGN KEY (benefit_id) REFERENCES benefits(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_submission_type (submission_type),
    INDEX idx_submission_status (status),
    INDEX idx_submission_created (created_at)
) ENGINE=InnoDB;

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

INSERT INTO categories (name, slug, description) VALUES
    ('Software & developer tools', 'software', 'Professional software, developer tools, hosting, and cloud credits.'),
    ('AI & productivity', 'productivity', 'Tools for research, writing, notes, organization, and collaboration.'),
    ('Design & creative', 'design', 'Design, illustration, video, and creative software for students.'),
    ('Courses & certifications', 'courses', 'Online courses, coding programs, and professional certificates.'),
    ('Entertainment & streaming', 'entertainment', 'Music, video, gaming, and other entertainment benefits.'),
    ('Student discounts & deals', 'discounts', 'Useful discounts on technology, shopping, and subscriptions.')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'GitHub Student Developer Pack',
    'github-student-developer-pack',
    'GitHub',
    'A collection of professional developer tools and learning resources for verified students.',
    id,
    'free',
    'You must be a currently enrolled student at a recognized educational institution.',
    'needs_verification',
    'An institution-issued student email address or other accepted proof of enrollment may be required.',
    'Open the official student developer pack page, sign in with a GitHub account, and follow the student verification steps.',
    'https://education.github.com/pack',
    1,
    NULL
FROM categories WHERE slug = 'software'
ON DUPLICATE KEY UPDATE title = VALUES(title), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'JetBrains student licenses',
    'jetbrains-student-licenses',
    'JetBrains',
    'Free educational licenses for JetBrains IDEs and developer tools.',
    id,
    'free',
    'You must be a student or teacher at an eligible educational institution.',
    'needs_verification',
    'JetBrains may request an academic email address or proof of educational status.',
    'Visit the official educational products page and complete the academic verification process.',
    'https://www.jetbrains.com/community/education/',
    1,
    NULL
FROM categories WHERE slug = 'software'
ON DUPLICATE KEY UPDATE title = VALUES(title), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Figma for Education',
    'figma-for-education',
    'Figma',
    'Collaborative interface design and prototyping tools for eligible education users.',
    id,
    'free',
    'Eligibility and regional availability depend on Figma education policy.',
    'needs_verification',
    'An academic email address or other proof of enrollment may be requested.',
    'Review the official education page and apply through Figma using your academic details.',
    'https://www.figma.com/education/',
    0,
    NULL
FROM categories WHERE slug = 'design'
ON DUPLICATE KEY UPDATE title = VALUES(title), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Microsoft 365 Education',
    'microsoft-365-education',
    'Microsoft',
    'Productivity applications and collaboration services offered through eligible schools.',
    id,
    'free',
    'Availability is determined by the participating institution and Microsoft education policy.',
    'needs_verification',
    'A qualifying school email address is usually required.',
    'Check eligibility on Microsoft’s official education page using your institution email.',
    'https://www.microsoft.com/education/products/office',
    0,
    NULL
FROM categories WHERE slug = 'software'
ON DUPLICATE KEY UPDATE title = VALUES(title), updated_at = CURRENT_TIMESTAMP;

-- Additional opportunities (same as database/more_opportunities.sql)

INSERT INTO categories (name, slug, description) VALUES
    ('Scholarships, programs & events', 'programs', 'Scholarships, exchange programmes, hackathons, contests and other opportunities.')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Azure for Students', 'azure-for-students', 'Microsoft',
    'Free Microsoft Azure cloud credit (advertised as USD 100 for 12 months) plus free tiers of popular Azure services. No credit card is needed to sign up.',
    id, 'free',
    'Full-time students aged 18 or older at an accredited institution.',
    'needs_verification',
    'Verification with a university email address or other academic proof.',
    'Open the Azure for Students page, sign in with a Microsoft account and verify your student status.',
    'https://azure.microsoft.com/free/students/', 1, NULL
FROM categories WHERE slug = 'software'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'AWS Educate', 'aws-educate', 'Amazon Web Services',
    'Free self-paced cloud computing training, hands-on labs in a real AWS console, and career pathways. No credit card required.',
    id, 'free',
    'Learners aged 13 or older; designed for students.',
    'needs_verification',
    'An email address is enough to register; no student ID is usually required.',
    'Register on the AWS Educate site and start a learning pathway or lab.',
    'https://aws.amazon.com/education/awseducate/', 0, NULL
FROM categories WHERE slug = 'software'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Google Colab (free tier)', 'google-colab-free', 'Google',
    'Run Python and Jupyter notebooks in the browser with free access to GPUs/TPUs, subject to usage limits. Great for data science and AI coursework.',
    id, 'free',
    'Anyone with a Google account.',
    'needs_verification',
    'No student verification needed.',
    'Open colab.research.google.com and sign in with a Google account.',
    'https://colab.research.google.com/', 0, NULL
FROM categories WHERE slug = 'software'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Autodesk Education Plan', 'autodesk-education-plan', 'Autodesk',
    'One year of free access to Autodesk software such as AutoCAD, Fusion, Revit, Maya and 3ds Max for learning purposes. Renewable each year while you stay eligible.',
    id, 'free',
    'Students and educators at qualified educational institutions.',
    'needs_verification',
    'Autodesk verifies student status through SheerID; you may need to upload proof of enrollment.',
    'Create an Autodesk account on the education page and complete the eligibility check.',
    'https://www.autodesk.com/education/home', 0, NULL
FROM categories WHERE slug = 'design'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Blender', 'blender-3d', 'Blender Foundation',
    'Professional open-source 3D creation suite for modelling, animation, rendering, VFX and video editing. Completely free for everyone, forever.',
    id, 'free',
    'Anyone. No student status required.',
    'confirmed',
    'No verification required.',
    'Download Blender from the official website for Windows, macOS or Linux.',
    'https://www.blender.org/download/', 0, CURDATE()
FROM categories WHERE slug = 'design'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'DaVinci Resolve (free version)', 'davinci-resolve-free', 'Blackmagic Design',
    'Free professional video editing, colour grading, visual effects and audio post-production software used in the film industry.',
    id, 'free',
    'Anyone. No student status required.',
    'confirmed',
    'No verification required; registration with an email may be requested before download.',
    'Download the free DaVinci Resolve version (not Studio) from the official site.',
    'https://www.blackmagicdesign.com/products/davinciresolve', 0, CURDATE()
FROM categories WHERE slug = 'design'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Notion Education Plan', 'notion-education-plan', 'Notion',
    'Free Education Plan for notes, study planners, group projects and wikis, with extra features compared with the regular free plan.',
    id, 'free',
    'Students at accredited colleges or universities. School (K-12) students are not eligible.',
    'needs_verification',
    'You must sign up with your school email address; Notion does not accept student IDs. Status is re-verified once a year.',
    'Sign up at notion.com with your university email, then switch to the Education Plan in Settings → Plans.',
    'https://www.notion.com/help/notion-for-education', 1, NULL
FROM categories WHERE slug = 'productivity'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Zotero', 'zotero-reference-manager', 'Zotero',
    'Free, open-source reference manager that collects sources from the web and automatically formats citations and bibliographies in APA, MLA, GOST and other styles.',
    id, 'free',
    'Anyone. Especially useful for coursework, theses and research papers.',
    'confirmed',
    'No verification required.',
    'Download Zotero and the browser connector, then install the Word or Google Docs plugin.',
    'https://www.zotero.org/download/', 0, CURDATE()
FROM categories WHERE slug = 'productivity'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'LibreOffice', 'libreoffice', 'The Document Foundation',
    'Free and open-source office suite with a word processor, spreadsheets and presentations that opens and saves Microsoft Office files.',
    id, 'free',
    'Anyone.',
    'confirmed',
    'No verification required.',
    'Download LibreOffice from the official website.',
    'https://www.libreoffice.org/download/download-libreoffice/', 0, CURDATE()
FROM categories WHERE slug = 'productivity'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Coursera Financial Aid', 'coursera-financial-aid', 'Coursera',
    'Apply for financial aid to get full access and a shareable certificate for Coursera courses from universities and companies such as Google, IBM, Meta, Yale and Stanford — often completely free.',
    id, 'free',
    'Learners who cannot afford the course fee. Available per course.',
    'needs_verification',
    'You fill in a short application describing your financial situation and goals; review can take around two weeks.',
    'Open a course page, click "Financial aid available" next to Enroll, and submit the application.',
    'https://www.coursera.org/courseraplus/financial-aid', 1, NULL
FROM categories WHERE slug = 'courses'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Google Career Certificates', 'google-career-certificates', 'Google',
    'Job-ready online certificates in IT Support, Data Analytics, UX Design, Project Management, Cybersecurity and Digital Marketing. Hosted on Coursera, where financial aid can make them free.',
    id, 'discounted',
    'Anyone; no degree or experience required.',
    'needs_verification',
    'Apply for Coursera financial aid on each course in the certificate to study for free.',
    'Choose a certificate on grow.google, enroll through Coursera, and request financial aid course by course.',
    'https://grow.google/certificates/', 0, NULL
FROM categories WHERE slug = 'courses'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Harvard CS50', 'harvard-cs50', 'Harvard University',
    'Harvard''s famous introduction to computer science, plus follow-up courses in Python, web development, AI and cybersecurity. Lectures, problem sets and a free CS50 certificate are available online.',
    id, 'free',
    'Anyone; no prior programming experience needed.',
    'confirmed',
    'No verification required for the free CS50 certificate.',
    'Open cs50.harvard.edu/x, watch the lectures and submit problem sets through the CS50 website.',
    'https://cs50.harvard.edu/x/', 1, CURDATE()
FROM categories WHERE slug = 'courses'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'freeCodeCamp', 'freecodecamp', 'freeCodeCamp.org',
    'Thousands of hours of free interactive coding lessons with free certifications in web development, JavaScript, Python, data analysis and machine learning.',
    id, 'free',
    'Anyone.',
    'confirmed',
    'No verification required.',
    'Create a free account and start the curriculum on freecodecamp.org/learn.',
    'https://www.freecodecamp.org/learn/', 0, CURDATE()
FROM categories WHERE slug = 'courses'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Kaggle Learn', 'kaggle-learn', 'Kaggle (Google)',
    'Short, practical micro-courses in Python, pandas, SQL, machine learning and deep learning, with free certificates, datasets and notebooks with free GPU time.',
    id, 'free',
    'Anyone with a Kaggle account.',
    'confirmed',
    'No verification required.',
    'Sign up on Kaggle and pick a course under Learn.',
    'https://www.kaggle.com/learn', 0, CURDATE()
FROM categories WHERE slug = 'courses'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Microsoft Learn', 'microsoft-learn', 'Microsoft',
    'Free learning paths for Azure, AI, Power BI, C# and more. Students may also be eligible for discounted Microsoft certification exams.',
    id, 'free',
    'Anyone for the training; exam discounts depend on student eligibility.',
    'needs_verification',
    'Exam discounts may require verification of academic status.',
    'Sign in to learn.microsoft.com and choose a learning path or certification.',
    'https://learn.microsoft.com/training/', 0, NULL
FROM categories WHERE slug = 'courses'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Khan Academy', 'khan-academy', 'Khan Academy',
    'Completely free courses in maths, statistics, physics, economics, computing and more — useful for catching up on university basics.',
    id, 'free',
    'Anyone.',
    'confirmed',
    'No verification required.',
    'Open khanacademy.org and start any course. An account lets you track progress.',
    'https://www.khanacademy.org/', 0, CURDATE()
FROM categories WHERE slug = 'courses'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Google Summer of Code', 'google-summer-of-code', 'Google',
    'Remote, paid summer programme where you write code for real open-source organisations with a mentor. Contributors receive a stipend. Contributor applications usually open in March.',
    id, 'event',
    'Applicants aged 18+ who are students or beginners in open source; check the current rules.',
    'needs_verification',
    'Eligibility is checked during the application; a project proposal is required.',
    'Follow the official timeline, pick an organisation, talk to its mentors and submit a proposal before the deadline.',
    'https://summerofcode.withgoogle.com/', 1, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'MLH Global Hack Week', 'mlh-global-hack-week', 'Major League Hacking',
    'Free, online week-long hackathon events run several times a year with daily challenges, workshops and livestreams. Good first hackathon experience.',
    id, 'event',
    'Open to students and beginners worldwide.',
    'needs_verification',
    'Registration with an MLH account.',
    'Check the MLH events page for the next Global Hack Week and register online.',
    'https://ghw.mlh.io/', 0, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'INAI Inter-University Hackathon', 'inai-inter-university-hackathon', 'INAI.kg',
    'Inter-university hackathon held in Bishkek in autumn and spring, where student teams from different universities build tech projects. The spring edition targets 1st–2nd year students.',
    id, 'event',
    'University students in Kyrgyzstan; check age and year requirements for each edition.',
    'needs_verification',
    'Registration as a team through INAI''s announcement.',
    'Follow inai.kg news and social media for the next registration announcement.',
    'https://inai.kg/', 0, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'ICPC Programming Contest', 'icpc-programming-contest', 'ICPC Foundation',
    'The world''s largest university programming contest. Teams of three students solve algorithm problems; regional rounds lead to the World Finals.',
    id, 'event',
    'University students; teams are registered through their university coach.',
    'needs_verification',
    'Your university must register the team; ask your faculty or competitive programming club.',
    'Find a team and coach at your university and register on icpc.global before the regional deadline.',
    'https://icpc.global/', 0, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Stipendium Hungaricum', 'stipendium-hungaricum', 'Tempus Public Foundation (Hungary)',
    'Hungarian government scholarship covering tuition, a monthly stipend, accommodation support and medical insurance for bachelor''s, master''s and PhD study in Hungary. Kyrgyzstan is a partner country.',
    id, 'free',
    'Citizens of partner countries, including Kyrgyzstan; nominated through the home country''s ministry.',
    'needs_verification',
    'Academic documents, language certificate and nomination by the sending authority.',
    'Read the call on the official site, apply online (usually around January) and complete the national nomination step.',
    'https://stipendiumhungaricum.hu/', 1, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Türkiye Scholarships', 'turkiye-burslari', 'Türkiye Burslari',
    'Fully funded Turkish government scholarship for bachelor''s, master''s and PhD study in Türkiye, including tuition, monthly stipend, accommodation, health insurance, a Turkish language course and a flight ticket.',
    id, 'free',
    'International students meeting the academic and age limits for their level of study.',
    'needs_verification',
    'Online application with transcripts, a personal statement and an interview for shortlisted applicants.',
    'Apply online at turkiyeburslari.gov.tr during the annual application window (usually January–February).',
    'https://www.turkiyeburslari.gov.tr/', 0, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'DAAD Scholarships Database', 'daad-scholarships', 'DAAD (German Academic Exchange Service)',
    'Searchable database of DAAD and other German scholarships for study, research and summer schools in Germany, filtered by your country and level of study.',
    id, 'free',
    'Depends on the scholarship; many are open to students and graduates from Kyrgyzstan.',
    'needs_verification',
    'Requirements and deadlines differ per programme.',
    'Use the database, choose Kyrgyzstan as your country of origin and read each programme''s call.',
    'https://www2.daad.de/deutschland/stipendium/datenbank/en/21148-scholarship-database/', 0, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Erasmus+ exchange and Erasmus Mundus', 'erasmus-plus', 'European Commission',
    'EU-funded semester exchanges through partnerships with Kyrgyz universities, and fully funded Erasmus Mundus joint master''s degrees across several European countries.',
    id, 'free',
    'Students at partner universities for exchanges; graduates for Erasmus Mundus master''s programmes.',
    'needs_verification',
    'Exchanges are selected by your university''s international office; Erasmus Mundus applications go to each programme.',
    'Ask your university''s international office about Erasmus+ partner universities, or browse the Erasmus Mundus catalogue.',
    'https://www.eacea.ec.europa.eu/scholarships/erasmus-mundus-catalogue_en', 0, NULL
FROM categories WHERE slug = 'programs'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Project Gutenberg', 'project-gutenberg', 'Project Gutenberg',
    'More than 75,000 free e-books — classic literature and non-fiction whose copyright has expired — to read online or download for e-readers.',
    id, 'free',
    'Anyone.',
    'confirmed',
    'No verification required.',
    'Search the catalogue and download books in EPUB, Kindle or HTML format.',
    'https://www.gutenberg.org/', 0, CURDATE()
FROM categories WHERE slug = 'entertainment'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;

INSERT INTO benefits (
    title, slug, provider, description, category_id, benefit_type,
    eligibility_requirements, kyrgyzstan_status, verification_requirements,
    claiming_instructions, official_url, featured, verification_date
)
SELECT
    'Open Library', 'open-library', 'Internet Archive',
    'Free digital library from the Internet Archive where you can read and borrow millions of books, including many textbooks.',
    id, 'free',
    'Anyone with a free account.',
    'needs_verification',
    'No verification required.',
    'Create a free Internet Archive account and borrow books in the browser.',
    'https://openlibrary.org/', 0, NULL
FROM categories WHERE slug = 'entertainment'
ON DUPLICATE KEY UPDATE title = VALUES(title), provider = VALUES(provider), description = VALUES(description),
    category_id = VALUES(category_id), benefit_type = VALUES(benefit_type), official_url = VALUES(official_url), updated_at = CURRENT_TIMESTAMP;
