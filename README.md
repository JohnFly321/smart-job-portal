# SkillBridge

SkillBridge is a recruitment platform for candidates and employers across a range of industries. Candidates can build profiles around their skills, explore job listings, and manage applications. Employers can publish roles, review applications, and keep hiring activity organized.

## Platform features

- Candidate and employer registration, profiles, and dashboards
- Employer company profiles, job postings, and application management
- Candidate job search, filters, applications, and application tracking
- Skill profiles and recommendations based on role requirements, proficiency, and experience
- Administrator tools for managing users, jobs, applications, and skills
- Password recovery using expiring, one-time reset links
- Responsive pages for desktop and mobile

## Technology

- PHP 8.0+
- MySQL or MariaDB
- Apache (XAMPP supported)
- HTML, CSS, and JavaScript
- Composer and PHPMailer

## Local setup

1. Install XAMPP and Composer.
2. Place the project in your web server's document root (for XAMPP, `C:\xampp\htdocs\smart-job-portal`).
3. Create the `smart_job_portal` database and import `database.sql` using phpMyAdmin or the MySQL command line.
4. Apply migrations `001_add_runtime_schema.sql` through `006_use_employer_supplied_job_banners.sql` from the `migrations` directory, in numeric order.
5. Copy `config/database.example.php` to `config/database.php` and adjust the connection settings for your local database.
6. Run `composer install` from the project directory.
7. Start Apache and MySQL/MariaDB, then open `http://localhost/smart-job-portal/`.

The database template defaults to the standard local MySQL port `3306`. If your database uses another port, update `DB_PORT` in your local `config/database.php`.

### Password recovery email

Email delivery is disabled until configured. To enable Gmail delivery, copy `config/mail.example.php` to `config/mail.local.php`, then enter a Gmail address and Google App Password in the local file. Do not use your regular Gmail password or publish `mail.local.php`. Reset links should use the deployed HTTPS address in `SITE_URL` before enabling email on a hosted site.

## Demo accounts

The imported sample database includes fictional accounts for trying the local app:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@portal.com` | `admin123` |
| Employer | `john@techcorp.com` | `employer123` |
| Candidate | `alice@example.com` | `candidate123` |

These are local demonstration credentials only. Change or remove them before deploying the application anywhere public.

## Project layout

- `admin/`, `candidate/`, and `employer/` contain role-specific pages.
- `assets/` contains styles, scripts, and sample job artwork.
- `config/` contains application configuration templates.
- `includes/` contains shared authentication, database, and UI helpers.
- `migrations/` contains schema and sample-data updates.

## Deployment and data

Use environment-specific database and mail credentials for hosted environments. Review access controls, configure HTTPS and server-side error logging, and use fictional accounts and listings when demonstrating the platform. Keep local credentials, resumes, profile photos, and other personal data out of source control.
