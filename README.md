# Class Contribution Verification System

A standalone class contribution verification system built with PHP, HTML, CSS, JavaScript, and MySQL.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/ClassContributionVerificationWeb2/`.
3. The app connects to the `class_contribution_verification` database using the settings in `config.php` (default XAMPP MySQL: `127.0.0.1`, user `root`, no password).

If the database and tables shown in phpMyAdmin already exist, keep using them; do not import the schema over data you need. For a new database, create and select it in phpMyAdmin before importing `schema.sql`. If upgrading the contribution-types table from the previous version, run `database/upgrade_contribution_types_amount_deadline.sql` once to add amount and deadline fields.

For non-default MySQL settings, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the private `.env` file or as server environment variables. Keep credentials out of source control.

For existing databases, run `database/upgrade_contributions_type_link.sql` once to link payment records to their contribution type. Student and parent accounts may make partial payments; the form prefills the remaining balance and the server prevents overpayment. A new request is blocked while one is pending, and more payments are allowed after verification until the contribution is fully paid. Rejected or not-verified requests do not reduce the balance. Payments are accepted through the contribution deadline date and blocked starting the following day. Student and parent dashboards show verified totals, pending amounts, and remaining balances, with a per-student breakdown for parents.

Teacher and class-treasurer contribution history includes a contribution-type filter and a student status roster for paid, partially paid, unpaid, pending, rejected, and not-verified payments. Pending payments provisionally reduce the displayed balance until rejected.

## Deploying on Hostinger

1. Select PHP 8.2 or newer and enable `pdo_mysql` and `fileinfo`.
2. Create a MySQL database and user in hPanel. Use the exact database host and credentials shown there.
3. Configure the private `.env` file with `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `APP_URL=https://your-domain.example`.
4. Upload the application files and run `composer install --no-dev --optimize-autoloader` in the app directory, or upload the generated `vendor/` directory.
5. In phpMyAdmin, select the new Hostinger database before importing `schema.sql` (its name often includes a hosting-account prefix). For an existing database, run only the required upgrade scripts from `database/`.
6. Change the seeded demo passwords—especially the administrator—or remove demo accounts before making the site public.
7. Keep HTTPS enabled and make `uploads/` writable by PHP. Keep its `.htaccess` file in place to prevent uploaded scripts from running.

## Password reset email

Password reset links are available only to approved, non-admin accounts. They are single-use and expire after one hour. Install dependencies with `composer install`, then run `database/upgrade_password_reset_tokens.sql` against an existing database (new installs get the table from `schema.sql`).

Configure SMTP in the ignored `.env` file. For Gmail, use an App Password rather than your regular Google password:

```dotenv
APP_URL=http://localhost/ClassContributionVerificationWeb2
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=tls
MAIL_USERNAME=your-address@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_FROM_ADDRESS=your-address@gmail.com
MAIL_FROM_NAME="Class Contribution"
```

Set `APP_URL` to the canonical origin for this app. Keep `.env` private and never commit mail credentials.

## Project layout

- `index.php` — public entry point
- `controllers/AppController.php` — application routing and page data
- `controllers/AuthController.php` — login, registration, and password reset actions
- `controllers/UserController.php` — account approval actions
- `controllers/ContributionController.php` — contribution type actions
- `controllers/VerificationController.php` — payment submission and review actions
- `models/` — user, contribution, verification, and password reset data helpers
- `views/includes/` — reusable presentation helpers
- `views/pages/` — shared application layout, authentication, and dashboard templates
- `config.php` — MySQL connection and shared helpers
- `assets/css/` — application stylesheets
- `assets/js/` — application JavaScript
- `assets/images/` — image assets
- `database/` — fresh-install schema and one-time database upgrades
- `uploads/` — submitted payment proof files

### Demo accounts

All demo accounts use the password `password`.

| Role | Email |
| --- | --- |
| Administrator | `admin@school.edu` |
| Teacher | `quinones.teacher@school.edu` |
| Parent | `quinones.parent@gmail.com` |
| Student | `quinones.student@school.edu` |
| Class treasurer | `treasurer.gomez@school.edu` |

Change demo passwords and remove demo accounts before deployment.

## Features

- Role-based registration approval: administrators approve teachers, and teachers approve students, parents, and class treasurers
- Role-based dashboards for administrators, teachers, class treasurers, parents, and students
- Admin directories for students, teachers, class treasurers, and parents, with parent/student account linking
- Teacher-managed contribution types with administrator approval
- Contribution requests with optional payment proof uploads
- Payment review, status filtering, inline proof previews, and contribution history

Teachers submit contribution names, amounts, and deadlines for approval. Administrators can approve or reject them. Only approved contributions with amount and deadline set appear in the parent/student payment request form.

The app's entry point is `index.php`; database access and shared PHP helpers are in `config.php`. Uploaded proofs are stored in `uploads/`.

## Accessibility

The interface includes keyboard skip navigation, visible focus states, labelled controls, semantic landmarks and tables, screen-reader announcements for feedback, and reduced-motion support. These are WCAG-aligned improvements; test with assistive technology and real users before claiming conformance.
