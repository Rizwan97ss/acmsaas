<?php

use App\Services\Localization\Text;

/*
|--------------------------------------------------------------------------
| Role-Based Access Control
|--------------------------------------------------------------------------
|
| Every permission is "{module}.{action}". Modules and their allowed actions
| are declared here and synced into the `permissions` table with
| `php artisan rbac:sync`. Default roles are declared using patterns
| (`*`, `students.*`, `*.view`) that are expanded against the registry.
|
*/

$crud = ['view', 'create', 'edit', 'delete', 'export'];
$approvable = [...$crud, 'approve'];

return [

    'super_admin_role' => 'super-admin',

    'cache_ttl' => 3600,

    'modules' => [
        // Platform & administration
        'schools' => ['label' => Text::mark('Schools & Branches'), 'group' => Text::mark('Administration'), 'actions' => $crud],
        'users' => ['label' => Text::mark('Users'), 'group' => Text::mark('Administration'), 'actions' => $crud],
        'roles' => ['label' => Text::mark('Roles & Permissions'), 'group' => Text::mark('Administration'), 'actions' => ['view', 'create', 'edit', 'delete']],
        'settings' => ['label' => Text::mark('Settings'), 'group' => Text::mark('Administration'), 'actions' => ['view', 'edit']],
        'audit_logs' => ['label' => Text::mark('Audit Logs'), 'group' => Text::mark('Administration'), 'actions' => ['view', 'export']],
        'integrations' => ['label' => Text::mark('API & Webhooks'), 'group' => Text::mark('Administration'), 'actions' => ['view', 'create', 'edit', 'delete']],
        'inquiries' => ['label' => Text::mark('Website Enquiries'), 'group' => Text::mark('Administration'), 'actions' => ['view', 'delete']],
        'organization' => ['label' => Text::mark('Management Body'), 'group' => Text::mark('Administration'), 'actions' => ['view', 'create', 'edit', 'delete']],
        'translations' => ['label' => Text::mark('Wording & Translations'), 'group' => Text::mark('Administration'), 'actions' => ['view', 'edit']],

        // Academics
        'academic_years' => ['label' => Text::mark('Academic Years'), 'group' => Text::mark('Academics'), 'actions' => $crud],
        'classes' => ['label' => Text::mark('Classes & Sections'), 'group' => Text::mark('Academics'), 'actions' => $crud],
        'subjects' => ['label' => Text::mark('Subjects'), 'group' => Text::mark('Academics'), 'actions' => $crud],
        'timetables' => ['label' => Text::mark('Timetables'), 'group' => Text::mark('Academics'), 'actions' => $crud],
        'attendance' => ['label' => Text::mark('Attendance'), 'group' => Text::mark('Academics'), 'actions' => $approvable],
        'exams' => ['label' => Text::mark('Examinations'), 'group' => Text::mark('Academics'), 'actions' => $approvable],
        'grades' => ['label' => Text::mark('Grades & Results'), 'group' => Text::mark('Academics'), 'actions' => $approvable],
        'assignments' => ['label' => Text::mark('Assignments & Homework'), 'group' => Text::mark('Academics'), 'actions' => $approvable],
        'online_exams' => ['label' => Text::mark('Online Exams'), 'group' => Text::mark('Academics'), 'actions' => [...$approvable, 'publish']],
        'question_bank' => ['label' => Text::mark('Question Bank'), 'group' => Text::mark('Academics'), 'actions' => ['view', 'create', 'edit', 'delete']],

        // People
        'admissions' => ['label' => Text::mark('Admissions'), 'group' => Text::mark('People'), 'actions' => $approvable],
        'students' => ['label' => Text::mark('Students'), 'group' => Text::mark('People'), 'actions' => $crud],
        'guardians' => ['label' => Text::mark('Parents & Guardians'), 'group' => Text::mark('People'), 'actions' => $crud],
        'teachers' => ['label' => Text::mark('Teachers'), 'group' => Text::mark('People'), 'actions' => $crud],
        'employees' => ['label' => Text::mark('Employees'), 'group' => Text::mark('People'), 'actions' => $crud],

        // Finance
        'fees' => ['label' => Text::mark('Fee Structures'), 'group' => Text::mark('Finance'), 'actions' => $crud],
        'invoices' => ['label' => Text::mark('Invoices'), 'group' => Text::mark('Finance'), 'actions' => $approvable],
        'payments' => ['label' => Text::mark('Payments'), 'group' => Text::mark('Finance'), 'actions' => $approvable],
        'expenses' => ['label' => Text::mark('Expenses'), 'group' => Text::mark('Finance'), 'actions' => $approvable],
        'accounting' => ['label' => Text::mark('Accounting'), 'group' => Text::mark('Finance'), 'actions' => $approvable],
        'payroll' => ['label' => Text::mark('Payroll'), 'group' => Text::mark('Finance'), 'actions' => $approvable],

        // HR & Operations
        'leaves' => ['label' => Text::mark('Leave Management'), 'group' => Text::mark('Operations'), 'actions' => $approvable],
        'library' => ['label' => Text::mark('Library'), 'group' => Text::mark('Operations'), 'actions' => $crud],
        'transport' => ['label' => Text::mark('Transport'), 'group' => Text::mark('Operations'), 'actions' => $crud],
        'inventory' => ['label' => Text::mark('Inventory'), 'group' => Text::mark('Operations'), 'actions' => $crud],
        'hostels' => ['label' => Text::mark('Hostels'), 'group' => Text::mark('Operations'), 'actions' => $crud],

        // Communication
        'announcements' => ['label' => Text::mark('Announcements'), 'group' => Text::mark('Communication'), 'actions' => $approvable],
        'events' => ['label' => Text::mark('Events'), 'group' => Text::mark('Communication'), 'actions' => $crud],
        'messages' => ['label' => Text::mark('Messages & Notifications'), 'group' => Text::mark('Communication'), 'actions' => ['view', 'create', 'delete']],
        'documents' => ['label' => Text::mark('Documents'), 'group' => Text::mark('Communication'), 'actions' => $crud],
        'certificates' => ['label' => Text::mark('Certificates'), 'group' => Text::mark('Communication'), 'actions' => $approvable],

        // Learning (LMS)
        'courses' => ['label' => Text::mark('Courses & Lessons'), 'group' => Text::mark('Learning'), 'actions' => $approvable],
        'live_classes' => ['label' => Text::mark('Live Classes'), 'group' => Text::mark('Learning'), 'actions' => $approvable],
        'quizzes' => ['label' => Text::mark('Quizzes & Tests'), 'group' => Text::mark('Learning'), 'actions' => $approvable],

        // Insights
        'reports' => ['label' => Text::mark('Reports'), 'group' => Text::mark('Insights'), 'actions' => ['view', 'export']],
        'analytics' => ['label' => Text::mark('Analytics'), 'group' => Text::mark('Insights'), 'actions' => ['view', 'export']],
    ],

    /*
    | Default system roles. `school_id` is null for these, so they are shared
    | templates across schools. Schools create custom roles that may inherit
    | from a system role via `parent`.
    */
    'roles' => [
        'super-admin' => [
            'name' => Text::mark('Super Admin'),
            'description' => Text::mark('Unrestricted platform access across all schools.'),
            'permissions' => ['*'],
        ],
        'school-admin' => [
            'name' => Text::mark('School Admin'),
            'description' => Text::mark('Full administration of a single school.'),
            'permissions' => ['*'],
            'except' => ['schools.create', 'schools.delete'],
        ],
        'principal' => [
            'name' => Text::mark('Principal'),
            'description' => Text::mark('Academic leadership with approval rights.'),
            'permissions' => ['*.view', '*.export', '*.approve', 'announcements.*', 'events.*', 'certificates.*', 'online_exams.publish'],
            'except' => ['schools.export', 'settings.view', 'inquiries.view'],
        ],
        'teacher' => [
            'name' => Text::mark('Teacher'),
            'description' => Text::mark('Manages classes, attendance, exams and assignments.'),
            'permissions' => [
                'classes.view', 'subjects.view', 'timetables.view', 'students.view', 'guardians.view',
                'attendance.view', 'attendance.create', 'attendance.edit',
                'exams.view', 'grades.view', 'grades.create', 'grades.edit',
                'assignments.view', 'assignments.create', 'assignments.edit', 'assignments.delete', 'announcements.view', 'events.view', 'messages.*', 'leaves.view', 'leaves.create',
                'library.view', 'documents.view',
                'courses.view', 'courses.create', 'courses.edit', 'courses.delete',
                'live_classes.view', 'live_classes.create', 'live_classes.edit', 'live_classes.delete',
                'quizzes.view', 'quizzes.create', 'quizzes.edit', 'quizzes.delete',
                'online_exams.view', 'online_exams.create', 'online_exams.edit', 'online_exams.delete', 'online_exams.export', 'online_exams.publish',
                'question_bank.view', 'question_bank.create', 'question_bank.edit', 'question_bank.delete',
            ],
        ],
        'student' => [
            'name' => Text::mark('Student'),
            'description' => Text::mark('Views own timetable, results, assignments and fees.'),
            'permissions' => [
                'timetables.view', 'attendance.view', 'exams.view', 'grades.view', 'assignments.view',
                'invoices.view', 'announcements.view', 'events.view', 'messages.view', 'library.view', 'documents.view',
                'transport.view', 'certificates.view',
                'courses.view', 'live_classes.view', 'quizzes.view', 'online_exams.view',
            ],
        ],
        'parent' => [
            'name' => Text::mark('Parent'),
            'description' => Text::mark('Views linked children\'s progress, attendance and fees.'),
            'permissions' => [
                'timetables.view', 'attendance.view', 'grades.view', 'assignments.view', 'invoices.view',
                'payments.view', 'announcements.view', 'events.view', 'messages.view',
                'messages.create', 'documents.view', 'library.view', 'transport.view', 'certificates.view',
                'courses.view', 'live_classes.view', 'quizzes.view', 'online_exams.view',
            ],
        ],
        'accountant' => [
            'name' => Text::mark('Accountant'),
            'description' => Text::mark('Manages fees, invoices, payments and expenses.'),
            'permissions' => ['fees.*', 'invoices.*', 'payments.*', 'expenses.*', 'accounting.*', 'students.view', 'guardians.view', 'reports.*'],
            'except' => ['invoices.approve', 'expenses.approve'],
        ],
        'hr' => [
            'name' => Text::mark('HR Manager'),
            'description' => Text::mark('Manages employees, payroll and leave.'),
            'permissions' => ['employees.*', 'teachers.*', 'payroll.*', 'leaves.*', 'reports.view'],
        ],
        'librarian' => [
            'name' => Text::mark('Librarian'),
            'description' => Text::mark('Manages the library catalogue and circulation.'),
            'permissions' => ['library.*', 'students.view', 'teachers.view'],
        ],
        'receptionist' => [
            'name' => Text::mark('Receptionist'),
            'description' => Text::mark('Front desk: admissions enquiries, visitors and messages.'),
            'permissions' => ['admissions.view', 'admissions.create', 'admissions.edit', 'students.view', 'guardians.view', 'events.view', 'announcements.view', 'messages.*'],
        ],
    ],

];
