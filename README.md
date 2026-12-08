# School Clinic Management System

A secure, browser-based clinic system for a secondary school: student health records, clinic visits and a live queue, triage with age-based vital-sign warnings, consultations (SOAP) with ICD-10 diagnoses, prescriptions with allergy and dose checks, pharmacy stock with batches and expiry, sick bay, hospital referrals, emergencies, immunisations, reports with PDF and Excel export, and a complete audit trail.

Built with **Laravel 12 · Blade · Tailwind CSS 4 · Alpine.js · MySQL 8 · PHP 8.2+**. It runs on the clinic PC under WAMP and is opened from any computer on the school network, for example `http://clinic.local`. The look follows the Fusaha Inventory design system: brand blue, soft cards, a light sidebar, and **dark mode by default** with a one-click switch to light (remembered per computer).

---

## 1. What is in the box

| Module | Highlights |
| --- | --- |
| **Patients** | Unique clinic numbers, photo, guardians (several, preferred contact, family doctor/hospital), blood group, genotype, allergies with severity, chronic conditions, long-term medicines, consents with scanned forms, documents, **medical alert banner on every screen** of an at-risk student, full history timeline, bulk import from Excel/CSV, annual class promotion, archive instead of delete, printable health card and complete health report |
| **Clinic visits** | One-tap sign-in, **live queue** (emergency → urgent → routine, longest wait first, auto-refresh), frequent-visitor flag, vital signs with **live age-based range warnings** and trend charts, SOAP notes that can never be silently overwritten (corrections are amendments), ICD-10 diagnoses with quick picks, rapid tests, treatment given, outcomes, follow-up reminders, excuse slips, injury and incident reports, parent contact log |
| **Pharmacy** | Drug, consumable and equipment catalogue, receiving stock with batch and expiry, **FEFO dispensing** (earliest expiry first), expired and quarantined batches **blocked**, low-stock and 90/60/30-day expiry alerts, adjustments (damaged, expired, returned, transferred), stock-take with variance report, requisitions with approval, suppliers and purchase history, dosing templates (e.g. malaria ACT by weight band), prescriptions with **allergy, duplicate and mg/kg dose checks**, drug labels, supervised-medication rounds, medicines brought from home |
| **Laboratory** | Test catalogue (28 starter tests: malaria RDT, haemoglobin, glucose, urinalysis, typhoid, pregnancy and more), requests from a visit or directly, urgent flag, sample collected, results entered per test and flagged **low / high / abnormal** against the normal range, request completes itself, printable result slip on the letterhead, results tab on the student's record, laboratory report, queue alert for lab staff, a **Laboratory scientist** role |
| **Verification** | Every report, letter, slip, card, prescription, laboratory report and blank form is printed on a formal letterhead (crest, school name, motto, address, contact details) with a **QR code and a 12-character verification code**. Scanning it, or typing the code at `/verify`, opens a public page that says the document is genuine and shows what it is, its reference, who issued it and when. It shows no medical details and only the student's initials. Withdraw a document in *Administration, Issued documents* and the page then warns that it should not be relied on |
| **Sick bay** | Wards and beds board, admissions, observation charts with trends, medication rounds, shift handover notes, long-stay alerts, discharge with outcome, current list for the principal and house masters |
| **Referrals** | Referral letter on the school letterhead, transport, escort and parent notification, hospital result tracking with returned report attached, hospital directory |
| **Emergencies** | Quick-reference protocols (asthma, sickle cell crisis, seizure, anaphylaxis, fracture, fainting, burns), one-click emergency record that instantly shows the student's allergies, conditions and contacts, first-aid kit register |
| **Immunisations** | Records per student, due and overdue lists, vaccination campaigns, coverage per vaccine and class, upload of cards from home |
| **Reports** | Daily register, termly health report, morbidity, frequent visitors, sick bay, referrals, drug consumption, stock and expiry, immunisation coverage, incidents, staff activity, individual student report. Filter by date, term, class, gender and hostel. Print on letterhead, export to PDF and Excel. **Anonymised** versions for school management |
| **Administration** | Staff accounts, **editable role permissions**, school profile and letterhead, thresholds, vital-sign ranges, master lists, duty roster, **audit log**, **backups with guided restore**, privacy and retention, restricted categories |

Role dashboards: nurse/doctor, pharmacist, principal (anonymised), teachers and house masters (notices), records officer.

---

## 2. Installation on WAMP (Windows)

**Requirements:** WAMP with **PHP 8.3 or newer** (WAMP menu › PHP › Version) and MySQL 8. Composer only if the `vendor` folder is not included in the copy you deploy.

**Setup is three steps:**

1. **Copy** the project folder to the clinic PC (for example `C:\Clinic`) and start WAMP until the tray icon is green.
2. **Edit `.env`** (copy `.env.example` to `.env` first if there is no `.env`). Everything you may want to set is in the `CLINIC_*` lines at the bottom:

   ```
   CLINIC_SCHOOL_NAME="Greenfield College"
   CLINIC_SCHOOL_SHORT=GFC
   CLINIC_SCHOOL_ADDRESS="1 School Road, Gombe"
   CLINIC_ADMIN_NAME="System Administrator"
   CLINIC_ADMIN_EMAIL=admin@clinic.local
   CLINIC_ADMIN_PASSWORD=          (leave empty: a strong password is generated and written here)
   CLINIC_BACKUP_DISK_PATH=D:\ClinicBackups
   ```
   Also check `DB_PORT` (3306 for WAMP) and `DB_PASSWORD`, and `APP_URL`.
3. **Double-click `scripts\setup.bat`** (or `scripts\setup.bat demo` to also load sample students, visits and stock). It finds PHP, creates the app key, **creates the database**, builds the tables, loads roles, ICD-10 list, vaccines, protocols and the drug catalogue, creates the super admin from `.env`, and precompiles the pages. It is safe to run again, and it prints the sign-in address, email and password at the end.

**Your super admin sign-in lives in `.env`** (`CLINIC_ADMIN_EMAIL` and `CLINIC_ADMIN_PASSWORD`). To change it: edit those lines, then double-click `scriptsdmin-reset.bat` (same as `php artisan clinic:admin`). The same file recovers access if the password is ever lost. Once the school is live, give `.env` the same care as a password: keep the PC and the folder private, and consider blanking `CLINIC_ADMIN_PASSWORD` after the school has changed it inside the system (blank = a new one is only generated when you next run `admin-reset.bat`).

Interface files are already compiled in `public/build`. Only if you change the design: `npm install` then `npm run build`.

No WAMP PHP in the usual folder? Set a `PHP_EXE` environment variable to the full path of `php.exe`; every script uses `scriptsind-php.bat` to pick it up.

**After updating the code, or editing `.env`, run [`scripts\optimize.bat`](scripts/optimize.bat)** (setup already does this once). It precompiles every page so the first person to open a screen does not wait, and caches settings and routes. (Use `clinic:warm-views`, not Laravel's `view:cache`: on Windows the latter's compiled files are never reused.)

**Speed tips for the clinic PC:** turn off Xdebug: in `C:\wamp64\bin\php\php8.3.28\` open both `php.ini` and `phpForApache.ini`, change the line `xdebug.mode =develop` to `xdebug.mode =off`, then restart WAMP (use your own PHP folder name) because it slows every page several times over and is only for developers; and if the first screens still feel slow after an update, exclude the project folder from real-time antivirus scanning. Measured on a development laptop with 5,182 students: searches 35–340 ms, opening a student's record about 0.25 s, dashboard about 0.4 s, once templates are compiled.

**PHP extensions needed** (all ship with WAMP): `pdo_mysql, mbstring, openssl, fileinfo, gd, zip, xml, curl, intl`.

### Apache and `clinic.local`
Follow the comments in [`scripts/apache-clinic.conf`](scripts/apache-clinic.conf): enable `mod_rewrite`, add the virtual host, give the clinic PC a fixed IP address, and map `clinic.local` to it in each computer's `hosts` file (or on the school router). No Apache? Double-click [`scripts/start-clinic.bat`](scripts/start-clinic.bat) and use `http://clinic-pc-name:8000`.

### Backups
1. In `.env` set `CLINIC_BACKUP_DISK_PATH` to a folder on a **second drive or external disk**.
2. **Administration › Backups › Back up now** takes a backup whenever you want. Do it at least **once a week**, before class promotion, before updates and at the end of each term. If the last backup is more than **5 days** old (`CLINIC_BACKUP_REMINDER_DAYS`), the bell shows a gentle reminder to the super admin.
3. The same page has download and **guided restore** (a safety copy is taken first). Copies beyond the newest 30 daily and 12 monthly are removed.
4. Optional automatic nightly backup: schedule `scripts
un-scheduler.bat` in Windows Task Scheduler to run every minute; the system then backs up at the time set in *School and clinic settings* (default 02:00). Manual backups work with or without it.

Test a restore once, on purpose, before you need it.

### One-click start for nurses
`scripts\setup.bat` puts a **School Clinic** icon on the desktop. Double-clicking it starts the database (WAMP) and the website if they are not running, then opens the sign-in page. Run `scripts\create-desktop-icon.bat` on any other computer that has the project folder. `scriptsutostart-on.bat` makes the clinic computer start the system by itself whenever Windows starts. `scripts\stop-clinic.bat` stops the website. Full new-clinic checklist: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

### Training nurses from another town
`scripts	raining.bat` starts a **practice copy** with made-up students in its own database and gives it a temporary public address (a free Cloudflare tunnel). Nurses open the address on their own phone or computer, sign in with the practice accounts and click along while you guide them by video call. Real clinic data is never touched, and the address stops working when you close the window. Full guide and a 90-minute session plan: [`docs/TRAINING.md`](docs/TRAINING.md).

### Power cuts
Put the clinic PC on a UPS. If the power or network fails anyway, use the blank paper forms in *Clinic › Printable forms (downtime)* and enter the visits afterwards: the sign-in screen has an *Entering this visit later* option with the real arrival time.

---

### Classes, arms, houses and hostels
Nothing is fixed. On a brand-new install the first lists come from `.env` (`CLINIC_CLASSES`, `CLINIC_ARMS`, `CLINIC_HOUSES`, `CLINIC_HOSTELS`, comma separated), and afterwards they belong to the school. Staff add more at any time: beside the **Class, Arm, House and Hostel** drop-downs on the student form there is a **+ Add new** shortcut that creates the entry on the spot (arms E, F, G ... or houses with any names, no colour needed). *Administration, Master lists* edits, turns off or removes them, and **Add several at once** takes a whole list in one go. Running `setup.bat` again never brings back anything the school removed or renamed, and never resets customised role permissions.

### Verification QR codes
The QR code opens the address in *School and clinic settings, Verification QR code* (empty = `APP_URL`). For a phone to open it, that address must be reachable from the phone: on the school Wi-Fi use the clinic PC's address, for example `http://192.168.1.20:8000`; if the school has a public address for the system, use that. The printed code under the QR can always be typed at `/verify` on any device that can reach the system.

### System name and logos
*Administration, School and clinic settings* has two logo uploads: the **letterhead logo** (printouts) and the **system logo** (sign-in page and menu), plus an editable **system name** (shown instead of "School Clinic").

## 3. Accounts and roles

`setup.bat` creates your super-admin account from `.env` (see above). With `demo` these sample accounts are also created (password: the value of `CLINIC_SEED_PASSWORD` in `config/clinic.php`, default shown in `.env.example`). **Delete them before real use** (*Administration › Staff accounts*).

| Role | Sample login | Sees |
| --- | --- | --- |
| Super admin | `admin@clinic.local` | everything |
| School nurse | `nurse@clinic.local` | full clinical access, dispensing, sick bay, parent contact |
| Doctor | `doctor@clinic.local` | clinical access, prescriptions, referrals, reviews and countersigns nurse notes |
| Pharmacist | `pharmacy@clinic.local` | pharmacy only; sees allergies when dispensing, nothing else clinical |
| Records officer | `records@clinic.local` | demographics and guardians only |
| Principal | `principal@clinic.local` | anonymised dashboards and reports, sick bay list, alerts, requisition approval |
| House master | `housemaster@clinic.local` | sick bay and notices for their own house |
| Class teacher | `teacher@clinic.local` | "seen at clinic" notices for their own class, no diagnosis |

Permissions are not hard-coded to roles: change them in *Administration › Roles and permissions*. Counselling and sexual/reproductive-health visits are **restricted**: only staff named in *Privacy and retention* can open them, not even the super admin.

New staff and password resets get a temporary password shown once; the person must choose their own at first sign-in. Passwords need 10+ characters with upper and lower case, a number and a symbol. The account locks for 15 minutes after 5 wrong attempts, and sessions end after 30 minutes of inactivity (all configurable).

---

## 4. Privacy and data protection (Nigeria Data Protection Act 2023)

* **Audit log**: every view, creation, change, deletion, print and export is recorded with user, time, record and computer. Entries cannot be edited or deleted by anyone.
* **Soft delete**: records are archived, never erased by ordinary users. Clinical notes are append-only.
* **Consent** for treatment, emergency treatment and medication is recorded with the scanned signed form; coverage is shown on the privacy page.
* **Retention**: archived records past the retention period (default 10 years) are *listed for review*. The system never deletes them on its own.
* **Confidentiality notice** on the sign-in page and on every printout (editable).
* **Least privilege**: role-based; restricted categories; anonymised management reports.

This supports compliance but is not legal advice. Have the school's data protection officer review the retention period and notices.

---

## 5. Testing

```bash
php vendor/phpunit/phpunit/phpunit                       # 34 logic tests on in-memory SQLite (also proves the schema is database-portable)
php -d memory_limit=2G vendor/phpunit/phpunit/phpunit -c phpunit.smoke.xml    # opens every page as every role, backup/restore round trip, 5,000-student speed test
```

The smoke suite uses the seeded development database; it only reads (the backup test restores a copy of itself).

---

## 6. Project layout

```
app/Models            Eloquent models; ClinicModel adds school scoping and the audit trail
app/Services          StockService (FEFO), PrescriptionSafety, VitalsService, ReportService, BackupService, AlertService
app/Support           Permissions registry, Settings, Sequence (numbering), Audit, Menu, Lists
app/Http/Controllers  Patients, Clinic, Pharmacy, SickBay, Referral, Emergency, Immunisation, Admin, Reports
database/migrations   All tables (no enums, no MySQL-only types, school_id on every main table)
database/seeders      Base data (run by clinic:install) and DemoSeeder (sample data)
resources/views       Blade views and components (x-card, x-field, x-badge, x-patient-picker, ...)
resources/css|js      Design tokens (Fusaha), dark/light theme, Alpine components, charts
config/clinic.php     Tunable defaults
scripts               run-scheduler.bat, start-clinic.bat, apache-clinic.conf
docs/USER-GUIDE.md    Day-to-day guide per role
```

---

## 7. Moving online later (build step 7)

The system is built to move: all tables come from migrations, every main table has `school_id` (queries are scoped to it, so several schools can share one install), enums and MySQL-only features are avoided, and files use Laravel's storage disks.

* **Supabase / PostgreSQL**: point `DB_CONNECTION=pgsql` at the Supabase database and run `php artisan migrate`. The logic tests already pass on SQLite, which uses the same portable subset. The backup module's dump uses `SHOW CREATE TABLE` (MySQL); on PostgreSQL use `pg_dump` or Supabase backups instead.
* **Files**: switch the `local` and `public` disks to S3-compatible storage (Supabase Storage) in `config/filesystems.php`.
* **SMS / email / parent portal / remote doctor access**: the parent contact log, guardians (phone, email, preferred contact) and the role system are the foundation. Add a notification channel and a parent role on top.

---

## 8. Troubleshooting

| Problem | Fix |
| --- | --- |
| White page or "500" | Check `storage\logs\laravel.log`. Make sure `storage` and `bootstrap\cache` are writable. |
| Pages are unstyled | The `public/build` folder must exist. Run `npm install` then `npm run build`. |
| "No application encryption key" | `php artisan key:generate` |
| Photos and logos do not show | `php artisan storage:link` |
| "Specified key was too long; max key length is 1000 bytes" during install | The database was creating MyISAM tables. The project now forces InnoDB. Empty the half-built database with `php artisan db:wipe --force`, then run `php artisan clinic:install` again. |
| Cannot sign in after many tries | The account is locked for 15 minutes, or ask an administrator to unlock it. |
| Other computers cannot open the site | Check the clinic PC's IP, Windows Firewall (port 80), and the `hosts` entry on the other computer. |
| Daily backup not running | Task Scheduler must run `scripts\run-scheduler.bat` every minute; check `storage\logs\scheduler.log`. |
"# FTC-local" 
