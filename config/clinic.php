<?php

/*
 * School Clinic Management System: tunable defaults.
 * Everything under "defaults" can be changed by the super admin in Settings > Clinic setup;
 * the values here are only used until the school saves its own.
 */
return [
    'default_school_id' => (int) env('CLINIC_DEFAULT_SCHOOL_ID', 1),

    // True only for the practice copy started by scripts\training.bat: shows a TRAINING badge on every screen.
    'training' => (bool) env('CLINIC_TRAINING', false),

    // Remind the super admin (once) to take a manual backup when the last one is older than this many days.
    'backup_reminder_days' => (int) env('CLINIC_BACKUP_REMINDER_DAYS', 5),

    // Password given to accounts created by the seeders. Every seeded admin must change it at first sign-in.
    'seed_password' => env('CLINIC_SEED_PASSWORD', 'Clinic@2026!'),

    // First-time setup, read from .env by `php artisan clinic:install` and `php artisan clinic:admin`.
    // Leave CLINIC_ADMIN_PASSWORD empty to have a strong one generated and written back into .env.
    'install' => [
        'school_name' => env('CLINIC_SCHOOL_NAME'),
        'school_short' => env('CLINIC_SCHOOL_SHORT'),
        'school_address' => env('CLINIC_SCHOOL_ADDRESS'),
        'admin_name' => env('CLINIC_ADMIN_NAME', 'System Administrator'),
        'admin_email' => env('CLINIC_ADMIN_EMAIL', 'admin@clinic.local'),
        'admin_password' => env('CLINIC_ADMIN_PASSWORD'),
        // Comma-separated lists, used once on a brand-new install. Everything can be changed later in Administration > Master lists.
        'classes' => env('CLINIC_CLASSES', 'JSS1,JSS2,JSS3,SS1,SS2,SS3'),
        'arms' => env('CLINIC_ARMS', 'A,B,C,D'),
        'houses' => env('CLINIC_HOUSES', ''),
        'hostels' => env('CLINIC_HOSTELS', ''),
    ],

    // Folder for daily backups. Point this at a second drive, e.g. D:\ClinicBackups (empty = storage/app/backups).
    'backup_path' => env('CLINIC_BACKUP_DISK_PATH') ?: null,

    'defaults' => [
        // Security
        'idle_timeout_minutes' => 30,
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
        'password_min_length' => 10,

        // Clinic rules
        'frequent_visit_threshold' => 5,      // visits per term before a student is flagged
        'sickbay_alert_hours' => 24,          // alert when someone has been admitted longer than this
        'expiry_alert_days' => '90,60,30',
        'followup_grace_days' => 0,
        'retention_years' => 10,              // how long archived health records are kept before review

        // Clinic hours
        'clinic_hours_start' => '07:30',
        'clinic_hours_end' => '17:00',
        'clinic_hours_note' => 'Emergencies are attended 24 hours a day.',

        // Backup retention
        'backup_keep_daily' => 30,
        'backup_keep_monthly' => 12,
        'backup_time' => '02:00',

        // Numbering prefixes
        'prefix_clinic_no' => 'CLN',

        // The system's own name and logo (sign-in page, sidebar). The logo path is set by uploading in School and clinic settings.
        'system_name' => 'School Clinic',
        // The address the verification QR codes open, for example http://192.168.1.20:8000. Empty = APP_URL.
        'verify_base_url' => '',
        'system_logo_path' => '',

        // Notices
        'confidentiality_notice' => 'This system holds confidential student health information protected under the Nigeria Data Protection Act 2023. '
            .'Access is for authorised clinic and school staff only. Every view, change, print and export is recorded against your name. '
            .'Do not share, copy or discuss records outside your duties.',
        'print_footer' => 'CONFIDENTIAL: student health information. Handle in line with the Nigeria Data Protection Act 2023.',
    ],

    'blood_groups' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
    'genotypes' => ['AA', 'AS', 'AC', 'SS', 'SC'],

    // Visit categories that only named staff may open
    'restricted_categories' => [
        'counselling' => 'Counselling',
        'reproductive_health' => 'Sexual and reproductive health',
    ],

    'frequencies' => [
        'STAT' => ['label' => 'Immediately (STAT)', 'per_day' => 1],
        'OD' => ['label' => 'Once daily (OD)', 'per_day' => 1],
        'BD' => ['label' => 'Twice daily (BD)', 'per_day' => 2],
        'TDS' => ['label' => 'Three times daily (TDS)', 'per_day' => 3],
        'QDS' => ['label' => 'Four times daily (QDS)', 'per_day' => 4],
        'NOCTE' => ['label' => 'At night (NOCTE)', 'per_day' => 1],
        'PRN' => ['label' => 'When needed (PRN)', 'per_day' => 1],
    ],

    // Clock times used when a schedule is generated for supervised medication
    'dose_times' => [
        1 => ['08:00'],
        2 => ['08:00', '20:00'],
        3 => ['08:00', '14:00', '20:00'],
        4 => ['06:00', '12:00', '18:00', '22:00'],
    ],
];
