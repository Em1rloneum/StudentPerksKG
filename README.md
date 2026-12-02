# StudentPerks KG

StudentPerks KG is a PHP/MySQL directory for student software, discounts, courses, subscriptions, and other benefits.

## Local Laragon setup

1. Place this folder inside Laragon's web root, usually `C:\laragon\www`, or create a Laragon virtual host pointing to this folder.
2. Start Apache and MySQL from Laragon.
3. Open phpMyAdmin from Laragon.
4. Import [`database/schema.sql`](database/schema.sql). The script creates the `studentperks_kg` database, tables, categories, and clearly marked sample records.
5. If your local MySQL credentials differ from Laragon's default, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the environment or update the local configuration before running the site.
6. Visit `http://studentperks-kg.test/` or the local URL configured by Laragon.

The default local connection expects MySQL at `127.0.0.1`, database `studentperks_kg`, user `root`, and an empty password. Do not use those defaults in production.

## Current features

- Responsive homepage and shared navigation.
- MySQL schema with foreign keys, indexes, full-text search, and sample benefit records.
- PDO connection using exceptions and native prepared statements.
- Server-side benefit search, category/type/availability filters, and sorting.
- Sample benefit records are marked `needs_verification` until an administrator confirms Kyrgyzstan availability.

The authentication, saved benefits, benefit details, reporting, and admin dashboard are included in the current implementation.

## Customer schedule and expiry emails

For an existing database, run `database/customer_functionality_migration.sql` once. A fresh install gets these tables and fields from `database/schema.sql`. Students can save any listing, including events, and add it to `schedule.php` with start and end dates. Admins can list events by choosing the **Event** benefit type.

To send opt-in expiry emails, configure PHP mail delivery on the host (for example, SMTP through the host's PHP mail setup), set `MAIL_FROM` and `APP_URL`, then schedule `php scripts/send_expiry_reminders.php` to run daily. On Windows Task Scheduler, run it once each morning with the PHP executable as the program and the script's absolute path as its argument. The script records successful sends so each registration gets at most one reminder.

## Student profiles, recommendations and reviews

For an existing database, run `database/profile_reviews_migration.sql` once (a fresh install from `database/schema.sql` already includes it).

- **Onboarding pop-up:** right after registering, students are asked for their university, year of study, field of study, interests (categories) and the kinds of opportunities they want. They can skip it; it can be reopened later with **Edit preferences** on the **For you** page.
- **For you (`recommendations.php`):** benefits are scored against the profile — matching interests, categories and keywords for the student's field, preferred benefit types, how many students in the same field saved it, and student ratings — and each card says why it was picked.
- **Reviews:** every benefit page has a **What students say** section. Students mark whether they used the opportunity or are planning to, leave a comment, and (if they used it) a 1–5 star rating. The average rating and star breakdown are shown on the benefit page and on Discover/For you cards. Students can edit or delete their own review; admins can delete any review.

## More opportunities (December 2026)

`database/more_opportunities.sql` adds 26 free or student-priced opportunities (cloud credits, free software, free certificate courses, hackathons, contests, scholarships and free e-books) and a **Scholarships, programs & events** category. Load it once in HeidiSQL (File → Load SQL file → F9). It is safe to run again. Fresh installs get it from `schema.sql`. Offers marked *Needs verification* should be checked by an admin against the official page before being set to *Confirmed*.

## Creating an administrator

Do not hardcode a production administrator password. After importing the schema, create a normal account through `register.php`, then promote that account locally from phpMyAdmin:

```sql
UPDATE users SET role = 'admin' WHERE email = 'your-local-admin@example.com';
```

Use a unique local password and remove or change administrator access when testing is complete.

## Student submissions

Logged-in users can submit feedback from `submit.php`. The form supports two submission types:

- **Suggestion:** includes a benefit title, provider, category, benefit type, description, and official provider link.
- **Complaint:** includes a description and the benefit being reported.

Administrators review submissions at `admin/submissions.php`. A suggestion can be approved directly into the `benefits` table. Complaints can be marked as reviewed or rejected. Submitted offers begin with `needs_verification` availability.
