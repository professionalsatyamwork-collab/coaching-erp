# coaching-erp

# Webotapp Coaching Institute Management ERP
## Enterprise Multi-Branch Coaching, Academy & Learning Management System
### Built with Laravel 11, PHP 8.4+, MySQL 8, Tailwind CSS, Alpine.js & Chart.js

---

## SaaS Multi-Tenant Setup

This application uses a shared MySQL/PostgreSQL database. Each institute is a tenant, identified by the first subdomain label matching `institutes.code` (for example, `wacademy.yourapp.com`). During development, `?institute=WACADEMY` can select a tenant. After login, the user's institute is resolved from their account and the request is checked against the selected institute.

Business tables carry an `institute_id`. Eloquent models apply an institute global scope; new writes set the tenant id and reject foreign records from other institutes. System roles are shared templates. When adding direct query-builder or SQL code, include an explicit `institute_id` condition because Eloquent scopes do not apply to raw queries. The migration backfills existing records from their branch, course, or parent record. Company, institute-root, payment-plan, and infrastructure tables are intentionally global.

### Institute signup and first login

Open `/register-institute` and create an institute admin account. Signup provisions the institute, main branch, current academic session, institute admin/teacher/student/parent roles, a starter course, zero-value three-part fee structure, classroom, first batch, branding settings, and a 14-day trial. Update the starter course fee before using it for admissions. The trial plan includes up to 100 students and one branch.

The seeded plans are configurable in the `plans` table:

| Plan | Monthly price | Students | Branches |
|---|---:|---:|---:|
| Trial | ₹0 | 100 | 1 |
| Growth | ₹1,499 | 500 | 3 |
| Scale | ₹3,999 | 2,500 | 10 |

These are initial defaults; set the prices and limits that match your commercial offer before launch. The existing sample institutes are migrated to an unlimited legacy plan so deployment does not unexpectedly lock existing data.

### Razorpay subscriptions

Set `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, and `RAZORPAY_WEBHOOK_SECRET` in the server environment. On first checkout, the backend creates the corresponding monthly Razorpay plan, creates the subscription, and returns the Razorpay authorization link. Subscription state changes are accepted only from signed webhooks. Configure this webhook URL in Razorpay:

```text
https://yourapp.com/billing/razorpay/webhook
```

Enable subscription events including `subscription.activated`, `subscription.charged`, `subscription.pending`, `subscription.halted`, `subscription.cancelled`, `subscription.completed`, `subscription.paused`, and `subscription.resumed`. The application verifies `X-Razorpay-Signature` against the raw request body and ignores duplicate event IDs. Update provider keys before accepting real payments.

The billing page is `/billing`. When a trial or paid period expires, authenticated tenant data remains readable while write requests are blocked. The model layer also enforces student and branch caps. To allow purchases, mail and server HTTPS must be configured in production.

### Institute data export

Institute admins can download a streaming JSON export from **Settings → Export institute data** (`/settings/export`). The export includes tenant-owned rows, institute branding, and related company name, while excluding password hashes and session secrets. Uploaded files are referenced by their stored paths and remain on the configured storage disk.

## Deployment with Docker

The production image uses PHP 8.4, Apache, MySQL 8.4, and the application's Vite build. PHP 8.4 is required by the committed Composer lock file. For a fresh Linux host with Docker Compose:

1. Copy `.env.example` to `.env`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://yourapp.com`, and generate a unique `APP_KEY` (for example, `base64:` followed by `openssl rand -base64 32`). Set strong `DB_PASSWORD` and `DB_ROOT_PASSWORD` values. Never commit `.env`.
2. Configure mail, Razorpay, and the public host. For wildcard tenant URLs, point `*.yourapp.com` to the HTTPS reverse proxy and set `SESSION_DOMAIN=.yourapp.com`.
3. Build and start the local database, then migrate and start the app and scheduler:

```sh
docker compose build
docker compose up -d db
docker compose run --rm app php artisan migrate --force
docker compose up -d app scheduler
```

The app listens on port `APP_PORT` (default `8080`) and exposes Laravel's `/up` health endpoint. Put an HTTPS reverse proxy in front of it. The `scheduler` service runs `backup:database` daily at `DB_BACKUP_TIME` and retains 14 backups. For off-host retention, set `BACKUP_DISK=s3` and configure the AWS/S3-compatible filesystem credentials, bucket, and `BACKUP_DIRECTORY`. The default local backup volume is persistent but is not an off-host disaster-recovery copy.

### Render deployment preparation

The repository also includes a Render Blueprint for a small paid pilot deployment using the Docker image, managed PostgreSQL, a persistent uploads disk, automatic HTTPS, and migrations before deploy. Render currently offers Singapore as its closest region for India-based users; review student-data location requirements before provisioning it. The Blueprint creates paid resources and shows their estimates for review before you confirm. The first production database is intentionally empty: create the first institute through **Start your 14-day trial** instead of importing or seeding local demo records.

The local SQLite database, private uploads, and backup files are excluded from Git. Keep the GitHub repository private. Configure an SMTP mail service before enabling password recovery, and add Razorpay credentials only when subscription billing is ready. Render Postgres paid plans include point-in-time recovery; the application's local daily dump is not an off-site backup unless an S3-compatible backup disk is configured.

For a managed MySQL/PostgreSQL database, set `DB_CONNECTION_DOCKER`, `DB_HOST_DOCKER`, `DB_PORT_DOCKER`, `DB_DATABASE_DOCKER`, and `DB_USERNAME_DOCKER` in `.env`, then start only `app` and `scheduler`. Configure managed backups as well as the application's daily dump. `docker compose exec app php artisan backup:database` creates a backup on demand.

Application errors use Laravel's daily log channel in the container. Monitor `/up`, container health, and `storage/logs`; point the reverse proxy's uptime monitor at the public HTTPS health URL.

---

## 1. Executive Summary & Capabilities
**Webotapp Coaching Institute Management ERP** is an enterprise operations management suite built specifically for educational institutions, test-prep academies (IIT-JEE / NEET / UPSC), IT bootcamps, and vocational training centers.

The application manages the entire educational operations lifecycle:

```text
Lead Inquiries ➔ Follow-ups ➔ Counselling ➔ Admission ➔ Batch Allocation ➔ Installment Dues 
➔ Cashier Payments ➔ Biometric Attendance ➔ LMS & Assignments ➔ Examinations ➔ Report Cards ➔ QR-Verified Certificates
```

---

## 2. Default Demo Login Credentials
The system comes pre-seeded with relationally consistent enterprise demo data matching Section 45 of the specification:

| Role | Email Address | Password | Capabilities |
|---|---|---|---|
| **Super Administrator** | `admin@coaching.com` | `password123` | Unrestricted global access, branch settings, financial reports, all campuses |
| **Branch Manager** | `manager.central@webotapp.com` | `password123` | Campus-level operations, batch timetables, admissions |
| **Academic Counsellor** | `counsellor1@webotapp.com` | `password123` | Leads CRM, pipeline, follow-up interactions, new admissions |
| **Chief Accountant** | `accounts@webotapp.com` | `password123` | Fee dues ledger, cashier collection desk, payment receipts, branch expenses |
| **Senior Faculty** | `alok.nath@webotapp.com` | `password123` | Daily attendance register, examinations, marks entry, LMS study materials |
| **Student** | `student1.aarav@apexcoach.test` | `password123` | 360-degree student profile, fees ledger, scorecards, certificates |

*Tip: The login page includes quick **One-Click Demo Login** buttons for instant role switching.*

---

## 3. Verified System Data (Section 45 Compliance)
- **Company**: 1 (`Webotapp EdTech Global Pvt Ltd`)
- **Institutes**: 2 (`Webotapp Academy`, `Webotapp Junior Science`)
- **Campuses / Branches**: 3 (`Indiranagar Central`, `Hebbal North`, `Digital / Hybrid Hub`)
- **Courses**: 10 (Digital Marketing, Web Development, Flutter, AI/ML, Python, Computer Fundamentals, Spoken English, Class 10 Tuition, JEE/NEET Prep, Tally Prime Accounting)
- **Subjects**: 30 Master Curriculum Subjects
- **Batches**: 20 Active Cohorts (Morning, Evening, Weekend)
- **Classrooms**: 10 High-tech Labs & Lecture Theatres
- **Students**: 100 Enrolled Students
- **Admissions / Enquiries**: 100 Leads & 100 Confirmed Admissions
- **Attendance Records**: 100 Session Biometric Attendance Logs
- **Fee Invoices & Payments**: 75 Fee Invoices & 50 Verified Cashier Payment Receipts
- **Examinations**: 10 Comprehensive Assessments & 100 Evaluated Scorecards
- **Assignments**: 20 Practical Lab Projects
- **Study Materials**: 30 Curated Handouts & Video Lectures
- **Certificates**: 10 Digitally Verifiable Credentials
- **Operating Expenses**: 10 Branch Administrative Vouchers

---

## 4. Key Functional Modules
1. **Executive Dashboard (`/dashboard`)**:
   - Real-time KPI metric cards (Students, Leads, Conversion Rate, Gross Fee Collections, Expenses, Net EBITDA Surplus).
   - Interactive Chart.js Cashflow Bar Chart & CRM Funnel Doughnut Chart.
   - Campus switcher dropdown supporting consolidated or campus-isolated views.
2. **Enquiries & Leads CRM (`/enquiries`)**:
   - Complete pipeline tracking (New, Contacted, Counselling Scheduled, Demo Attended, Converted, Dropped).
   - Priority badges (Urgent, High, Medium, Low).
   - Interaction history timeline with conversation logging and next follow-up dates.
   - 1-Click "Convert to Admission" pipeline bridge.
3. **Admissions & Enrolments (`/admissions`)**:
   - Official admission contract generation with automated Roll Number & Admission Number.
   - Dynamic fee calculator with scholarship/waiver deduction and installment split (1, 2, 3, 4, or 6 periods).
   - Optional instant down-payment cashier settlement right at enrollment desk.
4. **Student 360° Profile (`/students/{student}`)**:
   - Consolidated single pane of glass: Demographics, Guardian info, Assigned batches, Live attendance percentage, Fee dues ledger, Receipts, Exam scorecards, and Certificates.
5. **Courses & Syllabus (`/courses`)**:
   - Multi-category curriculum, duration definitions, base fee + 18% GST tax computation, subject mapping with theory vs practical lab tags.
6. **Batches & Timetable (`/batches`)**:
   - Physical classroom seating capacity tracking, faculty mentor assignment, weekly lecture timetable grid.
7. **Daily Attendance Register (`/attendance`)**:
   - Cohort attendance sheet with date picker, "All Present" / "All Absent" bulk toggles, late check-in tracking with arrival remarks.
8. **Fee Management & Cashier Desk (`/fees`)**:
   - Installment schedule ledger, collection modal supporting UPI, Cash, POS Card, IMPS/NEFT, and Cheque.
   - Instant generation of official printable Fee Receipts with institute GSTIN, itemized breakdown, and amount in words.
9. **Examinations & Report Cards (`/exams`)**:
   - Offline, Online CBT, and Hybrid exam scheduling.
   - Question bank curation with MCQs and explanations.
   - Rapid marks entry sheet with automatic percentage, grade (A+, A, B, C, F), and pass/fail determination.
   - Printable individual Student Scorecards / Academic Progress Reports.
10. **LMS & Assignments (`/lms/assignments` & `/lms/materials`)**:
    - Project deadlines, lab deliverables, lecture slide handouts, and video links.
11. **Certificates & Public Verification (`/certificates`)**:
    - Gold-bordered completion certificates with verification QR codes.
    - Public employer verification endpoint: `/verify-certificate/{code}`.
12. **Operating Expenses (`/expenses`)**:
    - Vouchers categorized under Utilities, Rent, Internet, Marketing, Printing, and Guest Faculty.
13. **Executive Analytics & Settings (`/reports` & `/settings`)**:
    - Cross-campus revenue distribution, payment method split, marketing lead sources attribution.
    - Multi-branch administration, staff user accounts, and system master parameters.

---

## 5. Verification & Automated Test Suite
Run the automated test suite anytime using:
```bash
php artisan test
```
The test suite is included in `tests/`. Run it in a PHP environment with Composer dependencies installed before release; it has not been executed as part of this SaaS implementation pass.

---

## 6. Local Development
To start the development server after installing dependencies and configuring the database:
```bash
php artisan serve
```
The default local address is:
```
http://127.0.0.1:8000
```
- Login: `http://127.0.0.1:8000/login`
