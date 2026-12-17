import type { LucideIcon } from 'lucide-react';
import {
    BarChart3,
    BookOpen,
    Building2,
    ClipboardList,
    Compass,
    GraduationCap,
    HelpCircle,
    Landmark,
    Megaphone,
    ShieldCheck,
    Truck,
    UserCog,
    Users,
    Wallet,
} from 'lucide-react';
import { msg } from '@/lib/i18n';
import { dashboard, help } from '@/routes';
import { index as learn } from '@/routes/learn';
import { dashboard as learningOverview } from '@/routes/learning';
import { index as learningCourses } from '@/routes/learning/courses';
import { index as learningLiveClasses } from '@/routes/learning/live-classes';
import { index as learningQuizzes } from '@/routes/learning/quizzes';
import { progress } from '@/routes/academics';
import { index as academicYears } from '@/routes/academics/academic-years';
import { index as assignments } from '@/routes/academics/assignments';
import { index as attendance } from '@/routes/academics/attendance';
import { index as classes } from '@/routes/academics/classes';
import { index as exams } from '@/routes/academics/exams';
import { index as gradeScales } from '@/routes/academics/grade-scales';
import { edit as periods } from '@/routes/academics/periods';
import { index as subjects } from '@/routes/academics/subjects';
import { index as timetable } from '@/routes/academics/timetable';
import { index as activityLogs } from '@/routes/admin/activity-logs';
import { index as auditLogs } from '@/routes/admin/audit-logs';
import { index as roles } from '@/routes/admin/roles';
import { index as settings } from '@/routes/admin/settings';
import { index as users } from '@/routes/admin/users';
import { index as webhooks } from '@/routes/admin/webhooks';
import { insights } from '@/routes/analytics';
import { index as apiTokens } from '@/routes/api-tokens';
import { index as announcements } from '@/routes/communication/announcements';
import { index as events } from '@/routes/communication/events';
import { index as messages } from '@/routes/communication/messages';
import { overview as accounting } from '@/routes/finance/accounting';
import { index as feeItems } from '@/routes/finance/fee-items';
import { index as invoices } from '@/routes/finance/invoices';
import { index as payments } from '@/routes/finance/payments';
import { mine as myLeave, requests as leaveRequests } from '@/routes/hr/leave';
import { index as payroll, mine as myPayslips } from '@/routes/hr/payroll';
import { index as imports } from '@/routes/imports';
import { index as libraryBooks } from '@/routes/library/books';
import { index as libraryLoans } from '@/routes/library/loans';
import { index as notifications } from '@/routes/notifications';
import { index as inventory } from '@/routes/operations/inventory';
import { index as transport } from '@/routes/operations/transport';
import { index as admissions } from '@/routes/people/admissions';
import { index as guardians } from '@/routes/people/guardians';
import { index as staff } from '@/routes/people/staff';
import { index as students } from '@/routes/people/students';
import { edit as preferences } from '@/routes/preferences';
import { edit as profile } from '@/routes/profile';
import { index as certificates } from '@/routes/records/certificates';
import { index as documents } from '@/routes/records/documents';
import { index as reports } from '@/routes/reports';
import { edit as security } from '@/routes/security';
import type { RouteDefinition } from '@/wayfinder';

export type GuideTone = 'sky' | 'emerald' | 'amber' | 'pink' | 'violet';

export type GuideLink = { label: string; href: RouteDefinition<'get'> };

export type GuideTopic = {
    title: string;
    steps: string[];
    tip?: string;
    link?: GuideLink;
};

export type GuideViewer = {
    canAny: (permissions: string[]) => boolean;
    isPortalUser: boolean;
};

export type GuideSection = {
    id: string;
    title: string;
    description: string;
    icon: LucideIcon;
    tone: GuideTone;
    visible: (viewer: GuideViewer) => boolean;
    topics: GuideTopic[];
};

/** Keys match the setup checklist sent by HelpController. */
export type SetupKey =
    | 'academic_year'
    | 'classes'
    | 'subjects'
    | 'periods'
    | 'grade_scales'
    | 'staff'
    | 'timetable'
    | 'students'
    | 'fees'
    | 'invoices';

export type SetupStep = {
    key: SetupKey | null;
    title: string;
    description: string;
    link: GuideLink;
};

const everyone = (): boolean => true;
const staffOnly = (viewer: GuideViewer): boolean => !viewer.isPortalUser;

/**
 * The order a new school should enter its data in. Steps with a key are ticked off
 * automatically once data exists.
 */
export const setupSteps: SetupStep[] = [
    {
        key: null,
        title: msg('Check the school settings'),
        description: msg(
            'Name and colours, time zone, currency, date format, school week, pass percentage and security rules.',
        ),
        link: { label: msg('Open settings'), href: settings() },
    },
    {
        key: 'academic_year',
        title: msg('Create the academic year and mark it current'),
        description: msg(
            'Add its terms too. Attendance, timetables, fees and reports all use the current year.',
        ),
        link: { label: msg('Academic years'), href: academicYears() },
    },
    {
        key: 'classes',
        title: msg('Add classes and their sections'),
        description: msg(
            'For example Grade 1 with sections A and B, each with a room and class teacher.',
        ),
        link: { label: msg('Classes & sections'), href: classes() },
    },
    {
        key: 'subjects',
        title: msg('Add subjects and attach them to classes'),
        description: msg(
            'Set how many periods a week each class has of each subject.',
        ),
        link: { label: msg('Subjects'), href: subjects() },
    },
    {
        key: 'periods',
        title: msg('Set the bell schedule'),
        description: msg(
            'The periods of the school day, with start and end times and breaks.',
        ),
        link: { label: msg('Bell schedule'), href: periods() },
    },
    {
        key: 'grade_scales',
        title: msg('Define a grading scale'),
        description: msg(
            'Grade bands (A = 90–100 …) used on results and report cards.',
        ),
        link: { label: msg('Grading scales'), href: gradeScales() },
    },
    {
        key: 'staff',
        title: msg('Add staff and give them accounts'),
        description: msg(
            'Add employees under Staff, then create sign-in accounts with the right role under Users.',
        ),
        link: { label: msg('Staff'), href: staff() },
    },
    {
        key: 'timetable',
        title: msg('Build the timetable'),
        description: msg(
            'Pick a section and place a subject and teacher in each period. Clashes are blocked.',
        ),
        link: { label: msg('Timetable'), href: timetable() },
    },
    {
        key: 'students',
        title: msg('Add students and parents'),
        description: msg(
            'Enrol new intake through Admissions, or add students directly. Then invite them and their parents to the portal.',
        ),
        link: { label: msg('Students'), href: students() },
    },
    {
        key: 'fees',
        title: msg('Set up the fee structure'),
        description: msg(
            'Fee items for the current year, for all classes or one class, plus any student discounts.',
        ),
        link: { label: msg('Fee structure'), href: feeItems() },
    },
    {
        key: 'invoices',
        title: msg('Generate the first invoices'),
        description: msg(
            'Bill whole classes at once from the fee items you chose.',
        ),
        link: { label: msg('Invoices'), href: invoices() },
    },
];

export const guideSections: GuideSection[] = [
    {
        id: 'getting-started',
        title: msg('Getting started'),
        description: msg('Finding your way around. Read this first.'),
        icon: Compass,
        tone: 'sky',
        visible: everyone,
        topics: [
            {
                title: msg('Finding your way around'),
                steps: [
                    msg(
                        'The menu on the left only shows what your role allows. If something you need is missing, ask an administrator for the permission.',
                    ),
                    msg(
                        'The Dashboard shows the figures and lists that matter to you.',
                    ),
                    msg(
                        'On a phone, open the menu with the button at the top left.',
                    ),
                    msg(
                        'Collapse the menu to icons with the button next to the page title.',
                    ),
                ],
                link: { label: msg('Go to the dashboard'), href: dashboard() },
            },
            {
                title: msg('Notifications'),
                steps: [
                    msg(
                        'The bell at the top of the page shows a number when something new arrives: announcements, messages and updates.',
                    ),
                    msg(
                        'Open a notification to go straight to it. It is then marked as read.',
                    ),
                    msg(
                        'Use “Mark all read” on the notifications page to clear the list.',
                    ),
                ],
                link: { label: msg('Notifications'), href: notifications() },
            },
            {
                title: msg('Lists, search and filters'),
                steps: [
                    msg(
                        'Most pages have a search box and filters above the list. Results update as you type.',
                    ),
                    msg(
                        'Long lists are split into pages. Use the page numbers at the bottom.',
                    ),
                    msg(
                        'Buttons for adding, editing or deleting only appear if your role allows it.',
                    ),
                ],
            },
            {
                title: msg('Coming back to this guide'),
                steps: [
                    msg(
                        'Open Help & guide from the Overview group in the menu at any time.',
                    ),
                    msg(
                        'Use the search box at the top of this page to find a topic.',
                    ),
                ],
                link: { label: msg('Help & guide'), href: help() },
            },
        ],
    },
    {
        id: 'teaching',
        title: msg('Teaching'),
        description: msg('Attendance, homework, marks and your timetable.'),
        icon: GraduationCap,
        tone: 'emerald',
        visible: (viewer) =>
            viewer.canAny([
                'attendance.create',
                'grades.create',
                'assignments.create',
            ]),
        topics: [
            {
                title: msg('Take attendance'),
                steps: [
                    msg('Open Attendance, choose your section and the date.'),
                    msg(
                        'Mark each student present, absent, late or excused. Everyone starts as present, so you usually only change the exceptions.',
                    ),
                    msg(
                        'Save. You can correct today and the past week; older days can only be changed by a supervisor.',
                    ),
                ],
                tip: msg(
                    'Parents see attendance in their portal straight away.',
                ),
                link: { label: msg('Attendance'), href: attendance() },
            },
            {
                title: msg('Set homework'),
                steps: [
                    msg('Open Assignments and choose Add.'),
                    msg(
                        'Pick the section and subject, add the instructions and a due date.',
                    ),
                    msg(
                        'Students and parents see it under My progress. Open the assignment to see who has submitted.',
                    ),
                ],
                link: { label: msg('Assignments'), href: assignments() },
            },
            {
                title: msg('Enter exam marks'),
                steps: [
                    msg('Open Exams & results and choose the exam.'),
                    msg(
                        'Pick your paper and section, then enter each student’s marks and save.',
                    ),
                    msg(
                        'Marks stay private until the exam is published by the principal or an administrator.',
                    ),
                ],
                link: { label: msg('Exams & results'), href: exams() },
            },
            {
                title: msg('Your timetable'),
                steps: [
                    msg('Timetable opens on your own teaching schedule.'),
                    msg(
                        'Switch to a section view to see a whole class’s week.',
                    ),
                ],
                link: { label: msg('Timetable'), href: timetable() },
            },
        ],
    },
    {
        id: 'learning',
        title: msg('Online learning (LMS)'),
        description: msg(
            'Courses, lessons, files, live classes and quizzes for your classes.',
        ),
        icon: BookOpen,
        tone: 'violet',
        visible: (viewer) =>
            !viewer.isPortalUser &&
            viewer.canAny([
                'courses.create',
                'live_classes.create',
                'quizzes.create',
            ]),
        topics: [
            {
                title: msg('Build a course'),
                steps: [
                    msg('Open Learning → Courses and choose New course.'),
                    msg(
                        'Pick the class, an optional section and the subject. You can only pick classes and subjects you teach.',
                    ),
                    msg(
                        'Add chapters, then lessons inside each chapter. Open a lesson to write notes and add materials.',
                    ),
                    msg(
                        'Set the course and each lesson to Published when students should see them. Students are notified once.',
                    ),
                ],
                tip: msg(
                    'Leave Section on “All sections” to share with the whole class, or tick “Only selected students” for extension or catch-up work.',
                ),
                link: { label: msg('Courses'), href: learningCourses() },
            },
            {
                title: msg('Add files and links'),
                steps: [
                    msg(
                        'In the lesson editor, upload PDFs, Word, PowerPoint, Excel, MP3, MP4 or images, or add any https:// link.',
                    ),
                    msg(
                        'Untick “Students may download” to make a file view-only.',
                    ),
                    msg(
                        'Files are private: students open them through short-lived links, only if the lesson is for them.',
                    ),
                ],
                tip: msg(
                    'Your school’s upload limit and storage quota are shown above the materials list.',
                ),
            },
            {
                title: msg('Run a live class'),
                steps: [
                    msg(
                        'Open Learning → Live classes → Schedule class and paste the Zoom, Meet or Teams link.',
                    ),
                    msg(
                        'Students are notified straight away and reminded shortly before the start.',
                    ),
                    msg(
                        'They can join from their learning page a few minutes before it starts; the link is not shown earlier.',
                    ),
                ],
                link: {
                    label: msg('Live classes'),
                    href: learningLiveClasses(),
                },
            },
            {
                title: msg('Set a quiz or test'),
                steps: [
                    msg(
                        'Open Learning → Quizzes & tests → New quiz, then add questions: single or multiple choice, true/false, short answer or essay.',
                    ),
                    msg(
                        'Publish it. Choice, true/false and short answers with accepted answers are marked automatically.',
                    ),
                    msg(
                        'Open a student’s attempt from Results to mark essays and add feedback.',
                    ),
                ],
                tip: msg(
                    'Questions lock once a student starts, so everyone is marked on the same paper.',
                ),
                link: {
                    label: msg('Quizzes & tests'),
                    href: learningQuizzes(),
                },
            },
            {
                title: msg('Follow progress'),
                steps: [
                    msg(
                        'Learning overview shows course completion, quiz averages and live classes coming up.',
                    ),
                    msg(
                        'Student engagement combines lessons completed, quiz scores, homework handed in and recent activity, and lists who may need a nudge.',
                    ),
                ],
                link: {
                    label: msg('Learning overview'),
                    href: learningOverview(),
                },
            },
        ],
    },
    {
        id: 'leadership',
        title: msg('Approvals and results'),
        description: msg('For the principal and school leaders.'),
        icon: ClipboardList,
        tone: 'violet',
        visible: (viewer) =>
            viewer.canAny([
                'exams.approve',
                'admissions.approve',
                'leaves.approve',
                'expenses.approve',
                'announcements.approve',
            ]),
        topics: [
            {
                title: msg('Run an exam and publish results'),
                steps: [
                    msg(
                        'Create the exam with its dates, then generate papers for each class and subject.',
                    ),
                    msg(
                        'Teachers enter marks. Check progress on the exam page.',
                    ),
                    msg(
                        'Choose Publish results when marking is complete. Students and parents then see results, grades and ranks, and report cards can be printed.',
                    ),
                    msg('Unpublish if you need to correct something.'),
                ],
                link: { label: msg('Exams & results'), href: exams() },
            },
            {
                title: msg('Decide admission applications'),
                steps: [
                    msg('Open Admissions and pick a pending application.'),
                    msg('Approve or reject it, with a note.'),
                    msg(
                        'Approved applications can then be enrolled into a section.',
                    ),
                ],
                link: { label: msg('Admissions'), href: admissions() },
            },
            {
                title: msg('Approve leave and expenses'),
                steps: [
                    msg(
                        'Leave requests and Expenses each list items waiting for a decision.',
                    ),
                    msg(
                        'Approve or reject with a reason. The requester is notified.',
                    ),
                ],
                link: { label: msg('Leave requests'), href: leaveRequests() },
            },
        ],
    },
    {
        id: 'people',
        title: msg('Students, parents and admissions'),
        description: msg('Adding people and giving them portal access.'),
        icon: Users,
        tone: 'emerald',
        visible: (viewer) =>
            viewer.canAny([
                'students.create',
                'guardians.create',
                'admissions.create',
                'students.view',
            ]),
        topics: [
            {
                title: msg('Admit a new student'),
                steps: [
                    msg(
                        'Open Admissions and record the application: the child, the class applied for and the parent’s contact details.',
                    ),
                    msg(
                        'After it is approved, choose Enrol and pick a section.',
                    ),
                    msg(
                        'The student record is created and enrolled, and the parent is linked. Siblings share the same parent when the phone or email matches.',
                    ),
                ],
                link: { label: msg('Admissions'), href: admissions() },
            },
            {
                title: msg('Add a student directly'),
                steps: [
                    msg('Open Students and choose New student.'),
                    msg(
                        'Fill in the details and pick a section to enrol them in.',
                    ),
                    msg('Link parents on the student’s page.'),
                ],
                tip: msg(
                    'National ID, medical notes and address are encrypted and only shown to people who may edit the student.',
                ),
                link: { label: msg('Students'), href: students() },
            },
            {
                title: msg('Import many records from Excel'),
                steps: [
                    msg(
                        'Open Bulk import (or choose Import on the Students, Staff, Admissions or Library page) and pick what to import.',
                    ),
                    msg(
                        'Download the Excel template and fill one row per record on the Data sheet. The Instructions sheet explains every column.',
                    ),
                    msg(
                        'Upload the file and choose Check file. Every row is checked and problems are listed by row number; nothing is saved yet.',
                    ),
                    msg(
                        'Fix any problems, upload again, then choose Import. All rows are saved together, or none are.',
                    ),
                ],
                tip: msg(
                    'For students, fill Class and Section to enrol them in the current year, and the Parent columns to add the parent. Children with the same parent phone or email share one parent record.',
                ),
                link: { label: msg('Bulk import'), href: imports() },
            },
            {
                title: msg('Invite a student or parent to the portal'),
                steps: [
                    msg(
                        'Make sure the person has an email address on their record.',
                    ),
                    msg(
                        'On the student’s or parent’s page, choose Invite to portal.',
                    ),
                    msg(
                        'They receive an email with a link to set their password. They only ever see their own (or their children’s) records.',
                    ),
                ],
                link: { label: msg('Parents & guardians'), href: guardians() },
            },
        ],
    },
    {
        id: 'finance',
        title: msg('Fees and finance'),
        description: msg('Invoices, payments, expenses and the accounts.'),
        icon: Wallet,
        tone: 'amber',
        visible: (viewer) =>
            viewer.canAny([
                'fees.view',
                'invoices.create',
                'payments.create',
                'expenses.create',
                'accounting.view',
            ]),
        topics: [
            {
                title: msg('Set up fees'),
                steps: [
                    msg(
                        'Open Fee structure and add fee items for the current year: tuition, transport, lab fee …',
                    ),
                    msg(
                        'Each item applies to every class or to one class, with a frequency.',
                    ),
                    msg(
                        'For a discount, open the student’s page and set a concession percentage.',
                    ),
                ],
                link: { label: msg('Fee structure'), href: feeItems() },
            },
            {
                title: msg('Bill a class'),
                steps: [
                    msg('Open Invoices and choose Generate invoices.'),
                    msg(
                        'Give it a title and dates, then pick the fee items and classes.',
                    ),
                    msg(
                        'Every enrolled student gets an invoice, with their discount applied.',
                    ),
                ],
                link: { label: msg('Invoices'), href: invoices() },
            },
            {
                title: msg('Record a payment'),
                steps: [
                    msg('Open the invoice and choose Record payment.'),
                    msg(
                        'Enter the amount, method and date. Part payments are fine.',
                    ),
                    msg('Print or share the receipt from the payment.'),
                    msg(
                        'A mistaken payment can be reversed from Payments, with a reason.',
                    ),
                ],
                link: { label: msg('Payments'), href: payments() },
            },
            {
                title: msg('Expenses and accounts'),
                steps: [
                    msg('Record spending under Expenses. Approvers review it.'),
                    msg(
                        'Invoices, payments, expenses and payroll post themselves to the accounts automatically.',
                    ),
                    msg(
                        'Accounting shows the balances and every journal entry.',
                    ),
                ],
                link: { label: msg('Accounting'), href: accounting() },
            },
        ],
    },
    {
        id: 'hr',
        title: msg('Staff, leave and payroll'),
        description: msg('Employee records, leave and monthly pay.'),
        icon: UserCog,
        tone: 'pink',
        visible: staffOnly,
        topics: [
            {
                title: msg('Apply for leave'),
                steps: [
                    msg(
                        'Open My leave and fill in the request form: leave type, dates and a reason.',
                    ),
                    msg('Choose Submit request.'),
                    msg('You are notified when it is approved or rejected.'),
                ],
                link: { label: msg('My leave'), href: myLeave() },
            },
            {
                title: msg('See your payslips'),
                steps: [
                    msg(
                        'Open My payslips to see each month’s pay once payroll is finalised.',
                    ),
                ],
                link: { label: msg('My payslips'), href: myPayslips() },
            },
            {
                title: msg('Run payroll (HR)'),
                steps: [
                    msg(
                        'Set each employee’s salary and allowances under Payroll → Salaries.',
                    ),
                    msg('Create a run for the month and review the payslips.'),
                    msg(
                        'Finalise the run. Payslips become visible to staff and the cost is posted to the accounts.',
                    ),
                ],
                link: { label: msg('Payroll'), href: payroll() },
            },
        ],
    },
    {
        id: 'library',
        title: msg('Library'),
        description: msg('The catalogue, lending and fines.'),
        icon: BookOpen,
        tone: 'violet',
        visible: (viewer) => viewer.canAny(['library.view']),
        topics: [
            {
                title: msg('Add books'),
                steps: [
                    msg(
                        'Open Catalogue and add each title with its number of copies.',
                    ),
                    msg(
                        'Increase the copies when more arrive. You cannot go below the number on loan.',
                    ),
                ],
                link: { label: msg('Catalogue'), href: libraryBooks() },
            },
            {
                title: msg('Lend and return'),
                steps: [
                    msg(
                        'Open Loans and choose Issue book. Type the student’s admission number or the staff number.',
                    ),
                    msg(
                        'The due date follows the loan period in settings. Borrowers over their limit, or with overdue books, are refused.',
                    ),
                    msg('Choose Return when the book comes back.'),
                ],
                tip: msg(
                    'Late returns get a fine. A student’s fine is added to a fee invoice automatically when “Bill student fines” is on in Library settings.',
                ),
                link: { label: msg('Loans'), href: libraryLoans() },
            },
        ],
    },
    {
        id: 'operations',
        title: msg('Transport, inventory, documents and certificates'),
        description: msg('Running the school’s operations and records.'),
        icon: Truck,
        tone: 'sky',
        visible: (viewer) =>
            viewer.canAny([
                'transport.view',
                'inventory.view',
                'documents.view',
                'certificates.view',
            ]),
        topics: [
            {
                title: msg('Transport'),
                steps: [
                    msg(
                        'Create routes with their vehicle, driver and capacity, and add the stops in order.',
                    ),
                    msg(
                        'Assign students to a route and stop. Seats are limited by capacity.',
                    ),
                ],
                link: { label: msg('Transport'), href: transport() },
            },
            {
                title: msg('Inventory'),
                steps: [
                    msg('Add items with their unit and reorder level.'),
                    msg(
                        'Record stock in, stock out and adjustments. Items below their reorder level are highlighted.',
                    ),
                ],
                link: { label: msg('Inventory'), href: inventory() },
            },
            {
                title: msg('Documents'),
                steps: [
                    msg(
                        'Upload PDFs, Office files or images (up to 10 MB), with a category and optionally for one class.',
                    ),
                    msg(
                        'Files are stored privately and only downloadable by people allowed to see them.',
                    ),
                ],
                link: { label: msg('Documents'), href: documents() },
            },
            {
                title: msg('Certificates'),
                steps: [
                    msg(
                        'Draft a certificate for a student, then Issue it. It gets a serial number.',
                    ),
                    msg(
                        'Print it. Every certificate carries a verification code and link anyone can use to check it is genuine.',
                    ),
                    msg(
                        'Revoke a certificate issued by mistake. Its verification page then shows it as revoked.',
                    ),
                ],
                link: { label: msg('Certificates'), href: certificates() },
            },
        ],
    },
    {
        id: 'communication',
        title: msg('Announcements, calendar and messages'),
        description: msg('Keeping everyone informed.'),
        icon: Megaphone,
        tone: 'pink',
        visible: (viewer) =>
            viewer.canAny([
                'announcements.view',
                'events.view',
                'messages.view',
            ]),
        topics: [
            {
                title: msg('Publish an announcement'),
                steps: [
                    msg('Open Announcements and choose New announcement.'),
                    msg(
                        'Choose who it is for: everyone, staff, students or parents, optionally one class.',
                    ),
                    msg(
                        'Publish it now, or save a draft. Publishing notifies everyone in the audience.',
                    ),
                    msg('Pin important announcements to keep them at the top.'),
                ],
                link: { label: msg('Announcements'), href: announcements() },
            },
            {
                title: msg('Add an event to the calendar'),
                steps: [
                    msg(
                        'Open Calendar and add the event with its dates, place and audience.',
                    ),
                    msg('People only see events meant for them.'),
                ],
                link: { label: msg('Calendar'), href: events() },
            },
            {
                title: msg('Send a message'),
                steps: [
                    msg(
                        'Open Messages and start a conversation, or reply to one.',
                    ),
                    msg(
                        'The other person is notified. Messages are stored encrypted.',
                    ),
                ],
                link: { label: msg('Messages'), href: messages() },
            },
        ],
    },
    {
        id: 'portal',
        title: msg('For students and parents'),
        description: msg('Everything in your portal.'),
        icon: GraduationCap,
        tone: 'emerald',
        visible: (viewer) => viewer.isPortalUser,
        topics: [
            {
                title: msg('Learn online'),
                steps: [
                    msg(
                        'Open My learning to see your courses, live classes, quizzes and homework.',
                    ),
                    msg(
                        'Open a lesson to read the notes, watch videos, listen to audio and open files. Choose Mark complete when you are done.',
                    ),
                    msg(
                        'Bookmark lessons to find them again; Continue takes you back to where you stopped.',
                    ),
                    msg(
                        'Join live classes from My learning when the Join button turns on, a few minutes before the start.',
                    ),
                ],
                tip: msg(
                    'Parents see the same page for their child, read-only. Use the child picker when you have more than one.',
                ),
                link: { label: msg('My learning'), href: learn() },
            },
            {
                title: msg('My progress'),
                steps: [
                    msg(
                        'One page per child: attendance this year, published exam results and open homework.',
                    ),
                    msg('Results appear once the school publishes them.'),
                ],
                link: { label: msg('My progress'), href: progress() },
            },
            {
                title: msg('Timetable and homework'),
                steps: [
                    msg('Timetable shows the weekly lessons for your class.'),
                    msg('Assignments lists homework with due dates.'),
                ],
                link: { label: msg('Timetable'), href: timetable() },
            },
            {
                title: msg('Fees'),
                steps: [
                    msg(
                        'Invoices lists every bill with what has been paid and what is still due.',
                    ),
                    msg(
                        'Open an invoice to see its lines and download receipts.',
                    ),
                ],
                link: { label: msg('Invoices'), href: invoices() },
            },
            {
                title: msg('School news and messages'),
                steps: [
                    msg(
                        'Announcements and the Calendar show news and events for you.',
                    ),
                    msg('Use Messages to contact the school.'),
                ],
                link: { label: msg('Announcements'), href: announcements() },
            },
        ],
    },
    {
        id: 'insights',
        title: msg('Insights and reports'),
        description: msg('Trends, forecasts and exports.'),
        icon: BarChart3,
        tone: 'sky',
        visible: (viewer) => viewer.canAny(['analytics.view', 'reports.view']),
        topics: [
            {
                title: msg('Insights'),
                steps: [
                    msg(
                        'Attendance trends, students at risk (low attendance or failing), performance by class and subject, and a fee-collection forecast.',
                    ),
                    msg(
                        'If Insights says the analytics service is unavailable, ask your technical administrator to start it. Everything else keeps working.',
                    ),
                ],
                link: { label: msg('Insights'), href: insights() },
            },
            {
                title: msg('Reports and exports'),
                steps: [
                    msg(
                        'Pick a report, set its filters and download it as CSV for Excel or Google Sheets.',
                    ),
                    msg('Every export is recorded in the audit log.'),
                ],
                link: { label: msg('Reports & exports'), href: reports() },
            },
        ],
    },
    {
        id: 'administration',
        title: msg('Administration'),
        description: msg('Users, roles, settings, logs and integrations.'),
        icon: Building2,
        tone: 'violet',
        visible: (viewer) =>
            viewer.canAny([
                'users.view',
                'roles.view',
                'settings.edit',
                'audit_logs.view',
                'integrations.view',
            ]),
        topics: [
            {
                title: msg('Create user accounts'),
                steps: [
                    msg(
                        'Open Users and choose New user. Give them one or more roles.',
                    ),
                    msg(
                        'Deactivate an account to block it immediately. The person is signed out on their next click.',
                    ),
                    msg(
                        'Students and parents get accounts through Invite to portal instead.',
                    ),
                ],
                link: { label: msg('Users'), href: users() },
            },
            {
                title: msg('Roles and permissions'),
                steps: [
                    msg(
                        'Each permission is an area and an action, for example Students → view or Invoices → approve.',
                    ),
                    msg(
                        'Built-in roles cover the usual jobs: School Admin, Principal, Teacher, Accountant, HR, Librarian, Receptionist, Student and Parent.',
                    ),
                    msg(
                        'Create your own role, optionally starting from a built-in one. You can only grant permissions you have yourself.',
                    ),
                ],
                link: { label: msg('Roles & permissions'), href: roles() },
            },
            {
                title: msg('School settings'),
                steps: [
                    msg(
                        'Branding, localization, academic rules, library rules, notifications and security are each a group under Settings.',
                    ),
                    msg(
                        'Security lets you require two-factor login for everyone and sign people out after a period of inactivity.',
                    ),
                ],
                link: { label: msg('Settings'), href: settings() },
            },
            {
                title: msg('Audit log and activity log'),
                steps: [
                    msg(
                        'Audit log: what changed, with old and new values, plus sign-ins and failed sign-ins.',
                    ),
                    msg(
                        'Activity log: every page visit and action for a day, with who did it and the result. Typed values are never recorded.',
                    ),
                ],
                link: { label: msg('Audit log'), href: auditLogs() },
            },
            {
                title: msg('Connect other systems'),
                steps: [
                    msg(
                        'Webhooks send events (student created, payment recorded, announcement published, certificate issued) to another system’s https address.',
                    ),
                    msg(
                        'Copy the signing secret when it is shown; it is shown only once. Use Send test and watch the delivery log.',
                    ),
                ],
                link: { label: msg('Webhooks'), href: webhooks() },
            },
            {
                title: msg('Look up a request'),
                steps: [
                    msg(
                        'Open the activity log, pick the day and filter by result to find denied or failed requests.',
                    ),
                ],
                link: { label: msg('Activity log'), href: activityLogs() },
            },
        ],
    },
    {
        id: 'account',
        title: msg('Your account and security'),
        description: msg('Profile, password, two-factor login and API tokens.'),
        icon: ShieldCheck,
        tone: 'amber',
        visible: everyone,
        topics: [
            {
                title: msg('Profile and password'),
                steps: [
                    msg(
                        'Open your name at the bottom of the menu, then Settings.',
                    ),
                    msg(
                        'Profile changes your name and email. Security changes your password.',
                    ),
                    msg(
                        'Changing your password signs you out on every other device and cancels your API tokens.',
                    ),
                ],
                link: { label: msg('Profile'), href: profile() },
            },
            {
                title: msg('Turn on two-factor login'),
                steps: [
                    msg(
                        'Open Settings → Security and choose Enable two-factor authentication.',
                    ),
                    msg(
                        'Scan the QR code with an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password …) and enter the code.',
                    ),
                    msg(
                        'Save the recovery codes somewhere safe. Each one works once if you lose your phone.',
                    ),
                    msg(
                        'You can also add a passkey to sign in with your fingerprint, face or device PIN.',
                    ),
                ],
                tip: msg(
                    'Your school may require two-factor login. If so, you are taken to this page until it is set up.',
                ),
                link: { label: msg('Security'), href: security() },
            },
            {
                title: msg('Look and preferences'),
                steps: [
                    msg(
                        'Appearance switches between light, dark and your device’s setting.',
                    ),
                    msg(
                        'Preferences lets you override some school settings for yourself, such as date format.',
                    ),
                ],
                link: { label: msg('Preferences'), href: preferences() },
            },
            {
                title: msg('Mobile apps and API tokens'),
                steps: [
                    msg(
                        'Mobile apps sign in with your email and password (plus your two-factor code).',
                    ),
                    msg(
                        'For scripts and other systems, create a token under Settings → API tokens. Pick what it may read and when it expires, and copy it straight away; it is shown once.',
                    ),
                    msg(
                        'A token can never do more than your own account. Revoke any token you no longer use.',
                    ),
                ],
                link: { label: msg('API tokens'), href: apiTokens() },
            },
        ],
    },
    {
        id: 'faq',
        title: msg('Questions and problems'),
        description: msg('Quick answers to common issues.'),
        icon: HelpCircle,
        tone: 'pink',
        visible: everyone,
        topics: [
            {
                title: msg('A menu item or button is missing'),
                steps: [
                    msg(
                        'Your role does not include that permission. Ask an administrator to add it to your role.',
                    ),
                ],
            },
            {
                title: msg('“This action is unauthorized”'),
                steps: [
                    msg(
                        'Your role does not allow that action. An administrator can change your role’s permissions.',
                    ),
                ],
            },
            {
                title: msg('I didn’t receive the invitation or password email'),
                steps: [
                    msg('Check your spam folder.'),
                    msg(
                        'Ask the school to check your email address on your record and send the invitation again, or use Forgot password on the sign-in page.',
                    ),
                ],
            },
            {
                title: msg('I lost my phone with the authenticator app'),
                steps: [
                    msg(
                        'Sign in with one of your recovery codes instead of the six-digit code.',
                    ),
                    msg(
                        'If you have none left, ask an administrator to open your account under Administration → Users and choose Turn off two-factor. Then sign in with your password and set it up again.',
                    ),
                ],
            },
            {
                title: msg(
                    'Attendance or invoices say there is no current year',
                ),
                steps: [
                    msg(
                        'An administrator must create the academic year and mark it current under Academic years.',
                    ),
                ],
                link: { label: msg('Academic years'), href: academicYears() },
            },
            {
                title: msg('I was signed out'),
                steps: [
                    msg(
                        'For safety, you are signed out after a period of inactivity, or straight away if your account is deactivated.',
                    ),
                ],
            },
        ],
    },
];

export const setupIcon = Landmark;
