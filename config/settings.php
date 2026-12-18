<?php

use App\Rules\CountryCode;
use App\Rules\SupportedCurrency;
use App\Services\Localization\Locales;
use App\Services\Localization\Text;

/*
|--------------------------------------------------------------------------
| Settings Registry
|--------------------------------------------------------------------------
|
| Every configurable setting is declared here once. The settings UI, the
| validation rules and the resolution order (user -> school -> global ->
| default) are all driven from this registry, so adding a setting never
| requires new controllers or pages.
|
| Supported types: string, text, boolean, integer, select, color.
| `scopes` lists where a value may be stored: global, school, user.
|
*/

return [

    'cache_ttl' => 3600,

    'groups' => [

        'branding' => [
            'label' => Text::mark('Branding'),
            'description' => Text::mark('Name, colours and theme shown across the application.'),
            'settings' => [
                'branding.app_name' => [
                    'label' => Text::mark('Display name'),
                    'type' => 'string',
                    'default' => null,
                    'rules' => ['nullable', 'string', 'max:80'],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Shown in the sidebar and browser title. Defaults to the school or application name.'),
                ],
                'branding.primary_color' => [
                    'label' => Text::mark('Primary colour'),
                    'type' => 'color',
                    'default' => '#4f46e5',
                    'rules' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
                    'scopes' => ['global', 'school'],
                ],
                'branding.default_theme' => [
                    'label' => Text::mark('Default theme'),
                    'type' => 'select',
                    'default' => 'system',
                    'options' => ['system' => Text::mark('System'), 'light' => Text::mark('Light'), 'dark' => Text::mark('Dark')],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Used until a user picks their own theme under Appearance.'),
                ],
            ],
        ],

        'localization' => [
            'label' => Text::mark('Localization'),
            'description' => Text::mark('Language, time zone, date formats and currency.'),
            'settings' => [
                'localization.locale' => [
                    'label' => Text::mark('Language'),
                    'type' => 'select',
                    'default' => null,
                    'optional' => true,
                    'options_from' => Locales::class,
                    'empty_label' => Text::mark('No preference'),
                    'scopes' => ['global', 'school', 'user'],
                    'description' => Text::mark('Everyone can choose their own in their account menu. Without a preference, the browser decides.'),
                ],
                'localization.timezone' => [
                    'label' => Text::mark('Time zone'),
                    'type' => 'string',
                    'default' => 'UTC',
                    'rules' => ['required', 'timezone:all'],
                    'scopes' => ['global', 'school', 'user'],
                ],
                'localization.date_format' => [
                    'label' => Text::mark('Date format'),
                    'type' => 'select',
                    'default' => 'Y-m-d',
                    'options' => ['Y-m-d' => '2026-01-31', 'd/m/Y' => '31/01/2026', 'm/d/Y' => '01/31/2026', 'd M Y' => '31 Jan 2026', 'locale' => Text::mark('As the language writes it')],
                    'scopes' => ['global', 'school', 'user'],
                    'description' => Text::mark('Month names follow the language. Other calendars than the Gregorian always show dates as the language writes them.'),
                ],
                'localization.time_format' => [
                    'label' => Text::mark('Time format'),
                    'type' => 'select',
                    'default' => 'H:i',
                    'options' => ['H:i' => Text::mark('24-hour (14:30)'), 'h:i A' => Text::mark('12-hour (02:30 PM)')],
                    'scopes' => ['global', 'school', 'user'],
                ],
                'localization.currency' => [
                    'label' => Text::mark('Currency code'),
                    'type' => 'string',
                    'default' => 'USD',
                    'rules' => ['required', 'string', 'size:3', 'alpha', SupportedCurrency::class],
                    'scopes' => ['global', 'school'],
                ],
                'localization.country' => [
                    'label' => Text::mark('Country'),
                    'type' => 'string',
                    'default' => null,
                    'rules' => ['nullable', 'string', 'size:2', 'alpha', CountryCode::class],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Two-letter code, such as PK or GB. Phone numbers typed without a country code are read as numbers of this country.'),
                ],
                'localization.digits' => [
                    'label' => Text::mark('Digits'),
                    'type' => 'select',
                    'default' => 'latn',
                    'options' => ['latn' => '0123456789', 'arab' => '٠١٢٣٤٥٦٧٨٩', 'arabext' => '۰۱۲۳۴۵۶۷۸۹'],
                    'scopes' => ['global', 'school', 'user'],
                ],
                'localization.calendar' => [
                    'label' => Text::mark('Calendar'),
                    'type' => 'select',
                    'default' => 'gregory',
                    'options' => ['gregory' => Text::mark('Gregorian'), 'islamic-umalqura' => Text::mark('Hijri (Umm al-Qura)'), 'persian' => Text::mark('Persian (Solar Hijri)'), 'buddhist' => Text::mark('Buddhist'), 'japanese' => Text::mark('Japanese')],
                    'scopes' => ['global', 'school', 'user'],
                    'description' => Text::mark('How dates are shown. They are always stored and typed in the Gregorian calendar.'),
                ],
                'localization.name_order' => [
                    'label' => Text::mark('Name order'),
                    'type' => 'select',
                    'default' => 'given_first',
                    'options' => ['given_first' => Text::mark('Given name first (Sara Khan)'), 'family_first' => Text::mark('Family name first (Khan Sara)')],
                    'scopes' => ['global', 'school'],
                ],
                'localization.week_starts_on' => [
                    'label' => Text::mark('Week starts on'),
                    'type' => 'select',
                    'default' => 'monday',
                    'options' => ['sunday' => Text::mark('Sunday'), 'monday' => Text::mark('Monday'), 'saturday' => Text::mark('Saturday')],
                    'scopes' => ['global', 'school'],
                ],
            ],
        ],

        'academic' => [
            'label' => Text::mark('Academic'),
            'description' => Text::mark('Academic calendar, attendance and grading defaults.'),
            'settings' => [
                'academic.year_start_month' => [
                    'label' => Text::mark('Academic year starts in'),
                    'type' => 'select',
                    'default' => '9',
                    'options' => [
                        '1' => Text::mark('January'), '2' => Text::mark('February'), '3' => Text::mark('March'), '4' => Text::mark('April'), '5' => Text::mark('May'), '6' => Text::mark('June'),
                        '7' => Text::mark('July'), '8' => Text::mark('August'), '9' => Text::mark('September'), '10' => Text::mark('October'), '11' => Text::mark('November'), '12' => Text::mark('December'),
                    ],
                    'scopes' => ['global', 'school'],
                ],
                'academic.school_week' => [
                    'label' => Text::mark('School week'),
                    'type' => 'select',
                    'default' => 'mon-fri',
                    'options' => [
                        'mon-fri' => Text::mark('Monday – Friday'),
                        'mon-sat' => Text::mark('Monday – Saturday'),
                        'sun-thu' => Text::mark('Sunday – Thursday'),
                        'sat-wed' => Text::mark('Saturday – Wednesday'),
                    ],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Days shown on timetables.'),
                ],
                'academic.attendance_mode' => [
                    'label' => Text::mark('Attendance mode'),
                    'type' => 'select',
                    'default' => 'daily',
                    'options' => ['daily' => Text::mark('Once per day'), 'period' => Text::mark('Every period')],
                    'scopes' => ['global', 'school'],
                ],
                'academic.pass_percentage' => [
                    'label' => Text::mark('Pass mark (%)'),
                    'type' => 'integer',
                    'default' => 40,
                    'rules' => ['required', 'integer', 'min:0', 'max:100'],
                    'scopes' => ['global', 'school'],
                ],
                'academic.attendance_alert_threshold' => [
                    'label' => Text::mark('At-risk attendance threshold (%)'),
                    'type' => 'integer',
                    'default' => 75,
                    'rules' => ['required', 'integer', 'min:0', 'max:100'],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Students below this attendance rate are flagged on the Insights page.'),
                ],
            ],
        ],

        'library' => [
            'label' => Text::mark('Library'),
            'description' => Text::mark('Loan periods, limits and overdue fines.'),
            'settings' => [
                'library.loan_days' => [
                    'label' => Text::mark('Loan period (days)'),
                    'type' => 'integer',
                    'default' => 14,
                    'rules' => ['required', 'integer', 'min:1', 'max:120'],
                    'scopes' => ['global', 'school'],
                ],
                'library.max_loans' => [
                    'label' => Text::mark('Books per borrower'),
                    'type' => 'integer',
                    'default' => 3,
                    'rules' => ['required', 'integer', 'min:1', 'max:20'],
                    'scopes' => ['global', 'school'],
                ],
                'library.fine_per_day' => [
                    'label' => Text::mark('Overdue fine per day (in cents)'),
                    'type' => 'integer',
                    'default' => 0,
                    'rules' => ['required', 'integer', 'min:0', 'max:100000'],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Use 0 for no fines. 1000 = 10.00 in the school currency.'),
                ],
                'library.bill_fines' => [
                    'label' => Text::mark('Bill student fines'),
                    'type' => 'boolean',
                    'default' => true,
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Add overdue fines for students to a fee invoice when the book is returned.'),
                ],
            ],
        ],

        'lms' => [
            'label' => Text::mark('Learning (LMS)'),
            'description' => Text::mark('Online learning content, live classes and storage limits for each school.'),
            'settings' => [
                'lms.enabled' => [
                    'label' => Text::mark('Enable the learning portal'),
                    'type' => 'boolean',
                    'default' => true,
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Turns courses, lessons, live classes and quizzes on or off for the school.'),
                ],
                'lms.max_upload_mb' => [
                    'label' => Text::mark('Largest file teachers can upload (MB)'),
                    'type' => 'integer',
                    'default' => 200,
                    'rules' => ['required', 'integer', 'min:1', 'max:2048'],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Also limited by the server’s PHP upload_max_filesize and post_max_size.'),
                ],
                'lms.storage_quota_mb' => [
                    'label' => Text::mark('Storage quota (MB)'),
                    'type' => 'integer',
                    'default' => 10240,
                    'rules' => ['required', 'integer', 'min:0', 'max:10485760'],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Total space for lesson materials and assignment files. 0 means unlimited.'),
                ],
                'lms.allow_downloads' => [
                    'label' => Text::mark('Allow downloads by default'),
                    'type' => 'boolean',
                    'default' => true,
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('Teachers can still change this for each material.'),
                ],
                'lms.live_class_reminder_minutes' => [
                    'label' => Text::mark('Live class reminder (minutes before)'),
                    'type' => 'integer',
                    'default' => 15,
                    'rules' => ['required', 'integer', 'min:0', 'max:1440'],
                    'scopes' => ['global', 'school'],
                    'description' => Text::mark('0 turns reminders off.'),
                ],
                'lms.join_early_minutes' => [
                    'label' => Text::mark('Students can join live classes early (minutes)'),
                    'type' => 'integer',
                    'default' => 10,
                    'rules' => ['required', 'integer', 'min:0', 'max:120'],
                    'scopes' => ['global', 'school'],
                ],
            ],
        ],

        'notifications' => [
            'label' => Text::mark('Notifications'),
            'description' => Text::mark('Which channels and automatic alerts are enabled.'),
            'settings' => [
                'notifications.email_enabled' => [
                    'label' => Text::mark('Email notifications'),
                    'type' => 'boolean',
                    'default' => true,
                    'scopes' => ['global', 'school', 'user'],
                ],
                'notifications.sms_enabled' => [
                    'label' => Text::mark('SMS notifications'),
                    'type' => 'boolean',
                    'default' => false,
                    'scopes' => ['global', 'school', 'user'],
                ],
                'notifications.notify_guardians_on_absence' => [
                    'label' => Text::mark('Alert guardians when a student is absent'),
                    'type' => 'boolean',
                    'default' => true,
                    'scopes' => ['global', 'school'],
                ],
            ],
        ],

        'security' => [
            'label' => Text::mark('Security'),
            'description' => Text::mark('Password policy, two-factor enforcement and session limits. Platform-wide.'),
            'settings' => [
                'security.password_min_length' => [
                    'label' => Text::mark('Minimum password length'),
                    'type' => 'integer',
                    'default' => 8,
                    'rules' => ['required', 'integer', 'min:8', 'max:128'],
                    'scopes' => ['global'],
                ],
                'security.password_require_mixed_case' => [
                    'label' => Text::mark('Require upper and lower case letters'),
                    'type' => 'boolean',
                    'default' => false,
                    'scopes' => ['global'],
                ],
                'security.password_require_numbers' => [
                    'label' => Text::mark('Require numbers'),
                    'type' => 'boolean',
                    'default' => false,
                    'scopes' => ['global'],
                ],
                'security.password_require_symbols' => [
                    'label' => Text::mark('Require symbols'),
                    'type' => 'boolean',
                    'default' => false,
                    'scopes' => ['global'],
                ],
                'security.require_two_factor' => [
                    'label' => Text::mark('Require two-factor authentication for all users'),
                    'type' => 'boolean',
                    'default' => false,
                    'scopes' => ['global'],
                    'description' => Text::mark('Users without 2FA are sent to Security settings until they enable it.'),
                ],
                'security.require_two_factor_staff' => [
                    'label' => Text::mark('Require two-factor authentication for staff and administrators'),
                    'type' => 'boolean',
                    'default' => false,
                    'scopes' => ['global'],
                    'description' => Text::mark('Applies to every role except Student and Parent. Use this to protect staff accounts without asking families to set up an authenticator app.'),
                ],
                'security.session_idle_timeout' => [
                    'label' => Text::mark('Idle session timeout (minutes)'),
                    'type' => 'integer',
                    'default' => 10,
                    'rules' => ['required', 'integer', 'min:0', 'max:1440'],
                    'scopes' => ['global'],
                    'description' => Text::mark('0 disables the idle timeout.'),
                ],
            ],
        ],

    ],

];
