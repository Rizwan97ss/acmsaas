import type { LucideIcon } from 'lucide-react';
import {
    BarChart3,
    BookOpen,
    Building2,
    Bus,
    CalendarClock,
    ClipboardCheck,
    FileSpreadsheet,
    FileUp,
    GraduationCap,
    HeartHandshake,
    KeyRound,
    Landmark,
    LockKeyhole,
    Megaphone,
    Network,
    PlugZap,
    Rocket,
    School,
    ScrollText,
    Settings2,
    ShieldCheck,
    Sparkles,
    UserRoundCheck,
    Users,
    Wallet,
} from 'lucide-react';
import { msg } from '@/lib/i18n';

/**
 * Everything written on the landing page lives here, so wording can change without
 * touching layout. Claims must stay true to what the software does today.
 *
 * Fill the "owner" blocks (contact details, social links, legal pages, testimonials,
 * client logos, prices) with verified information only. Empty values are hidden.
 */

export type Tone = 'navy' | 'emerald' | 'gold' | 'sky' | 'crimson' | 'violet';

export const toneTile: Record<Tone, string> = {
    navy: 'from-navy-700 to-royal-500 shadow-navy-500/25',
    emerald: 'from-emerald-600 to-teal-500 shadow-emerald-500/25',
    gold: 'from-gold-500 to-orange-500 shadow-gold-500/30',
    sky: 'from-sky-600 to-cyan-500 shadow-sky-500/25',
    crimson: 'from-crimson-600 to-rose-500 shadow-crimson-500/25',
    violet: 'from-royal-600 to-navy-500 shadow-royal-500/25',
};

export const toneSoft: Record<Tone, string> = {
    navy: 'bg-navy-50 text-navy-700 dark:bg-navy-500/15 dark:text-navy-200',
    emerald:
        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-200',
    gold: 'bg-gold-50 text-gold-800 dark:bg-gold-500/15 dark:text-gold-200',
    sky: 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-200',
    crimson:
        'bg-crimson-50 text-crimson-700 dark:bg-crimson-500/15 dark:text-crimson-200',
    violet: 'bg-royal-50 text-royal-700 dark:bg-royal-500/15 dark:text-royal-200',
};

/* ------------------------------------------------------------------ owner */

export const owner = {
    /** Shown in the contact section and footer when filled in. */
    contact: {
        email: '',
        phone: '',
        address: '',
        hours: '',
    },
    /** e.g. { label: 'LinkedIn', href: 'https://linkedin.com/company/…' } */
    social: [] as { label: string; href: string }[],
    /** e.g. { label: 'Privacy policy', href: '/privacy' } — add once the pages exist. */
    legal: [] as { label: string; href: string }[],
    /**
     * Verified customer quotes only, with permission to publish.
     * e.g. { quote: '…', name: 'Jane Doe', role: 'Principal', organization: 'Example School' }
     */
    testimonials: [] as {
        quote: string;
        name: string;
        role: string;
        organization: string;
    }[],
    /** Names of schools or partners you may publicly list. */
    clients: [] as string[],
};

/* ---------------------------------------------------------------- navigation */

export const productMenu: {
    label: string;
    description: string;
    href: string;
    icon: LucideIcon;
}[] = [
    {
        label: msg('Modules'),
        description: msg('Every area of school life, in one system.'),
        href: '#modules',
        icon: Sparkles,
    },
    {
        label: msg('Feature tour'),
        description: msg('See how the key workflows fit together.'),
        href: '#features',
        icon: Rocket,
    },
    {
        label: msg('Security'),
        description: msg('Encryption, two-factor sign-in and audit trails.'),
        href: '#security',
        icon: ShieldCheck,
    },
    {
        label: msg('Integrations'),
        description: msg('Excel import, REST API and webhooks.'),
        href: '#integrations',
        icon: PlugZap,
    },
];

export const navLinks = [
    { label: msg('How it works'), href: '#how-it-works' },
    { label: msg('Who it’s for'), href: '#use-cases' },
    { label: msg('Plans'), href: '#plans' },
    { label: msg('FAQ'), href: '#faq' },
];

/* ---------------------------------------------------------------------- about */

export const values: {
    title: string;
    text: string;
    icon: LucideIcon;
    tone: Tone;
}[] = [
    {
        title: msg('One source of truth'),
        text: msg(
            'Admissions, classes, attendance, results, fees and payroll share the same records, so nothing is typed twice and nothing drifts out of date.',
        ),
        icon: Network,
        tone: 'navy',
    },
    {
        title: msg('Privacy by default'),
        text: msg(
            'Sensitive details are encrypted in the database, masked on screen for people who don’t need them, and every change is recorded.',
        ),
        icon: LockKeyhole,
        tone: 'emerald',
    },
    {
        title: msg('Built for every role'),
        text: msg(
            'Administrators, teachers, accountants, librarians, students and parents each see exactly what their role allows, nothing more.',
        ),
        icon: UserRoundCheck,
        tone: 'gold',
    },
];

/* -------------------------------------------------------------------- modules */

export const modules: {
    title: string;
    text: string;
    icon: LucideIcon;
    tone: Tone;
    points: string[];
}[] = [
    {
        title: msg('Students & admissions'),
        text: msg('From the first application to graduation.'),
        icon: GraduationCap,
        tone: 'navy',
        points: [
            msg('Application → approval → enrolment workflow'),
            msg('Parents shared between siblings'),
            msg('Automatic admission numbers'),
        ],
    },
    {
        title: msg('Academics'),
        text: msg('Plan the year and run every lesson.'),
        icon: CalendarClock,
        tone: 'violet',
        points: [
            msg('Years, terms, classes and sections'),
            msg('Timetables with clash detection'),
            msg('Assignments with online submission'),
        ],
    },
    {
        title: msg('Attendance & results'),
        text: msg('Daily records and fair, transparent grading.'),
        icon: ClipboardCheck,
        tone: 'emerald',
        points: [
            msg('Daily attendance with parent alerts'),
            msg('Exams, grading scales and ranks'),
            msg('Printable report cards'),
        ],
    },
    {
        title: msg('Fees & accounting'),
        text: msg('Every rupee, dollar or dirham accounted for.'),
        icon: Wallet,
        tone: 'gold',
        points: [
            msg('Fee structures, concessions and invoices'),
            msg('Payments, receipts and reversals'),
            msg('Double-entry ledger behind every posting'),
        ],
    },
    {
        title: msg('HR & payroll'),
        text: msg('Look after the people who run your school.'),
        icon: Landmark,
        tone: 'crimson',
        points: [
            msg('Teaching and non-teaching staff records'),
            msg('Leave requests with yearly allowances'),
            msg('Monthly payroll runs and payslips'),
        ],
    },
    {
        title: msg('Communication'),
        text: msg('Reach the right people, every time.'),
        icon: Megaphone,
        tone: 'sky',
        points: [
            msg('Announcements and events by audience'),
            msg('Private, encrypted messages'),
            msg('In-app notifications'),
        ],
    },
    {
        title: msg('Library, transport & inventory'),
        text: msg('The operations that keep the day moving.'),
        icon: Bus,
        tone: 'emerald',
        points: [
            msg('Catalogue, loans and automatic fine invoices'),
            msg('Routes, stops and seat capacity'),
            msg('Stock movements that never go negative'),
        ],
    },
    {
        title: msg('Records & certificates'),
        text: msg('Paperwork without the paper chase.'),
        icon: ScrollText,
        tone: 'navy',
        points: [
            msg('Secure document sharing'),
            msg('Numbered, approved certificates'),
            msg('Public verification links'),
        ],
    },
    {
        title: msg('Insights & reports'),
        text: msg('Decisions backed by your own data.'),
        icon: BarChart3,
        tone: 'violet',
        points: [
            msg('Attendance and fee trend analysis'),
            msg('Forecasting from historical data'),
            msg('CSV exports for every report'),
        ],
    },
];

/* ---------------------------------------------------------------- why choose */

export const reasons: { title: string; text: string; icon: LucideIcon }[] = [
    {
        title: msg('Security you can explain to parents'),
        text: msg(
            'Two-factor sign-in, passkeys, encrypted personal data, automatic sign-out and a full audit trail come as standard.',
        ),
        icon: ShieldCheck,
    },
    {
        title: msg('Approvals where they matter'),
        text: msg(
            'Results, expenses, leave, announcements and certificates follow approval steps, and nobody approves their own request.',
        ),
        icon: KeyRound,
    },
    {
        title: msg('Start with the data you have'),
        text: msg(
            'Bring students, parents, staff and books across from Excel. Every row is checked before anything is saved.',
        ),
        icon: FileUp,
    },
    {
        title: msg('Open to your other systems'),
        text: msg(
            'A versioned REST API and signed webhooks connect mobile apps, accounting tools and anything else you use.',
        ),
        icon: PlugZap,
    },
    {
        title: msg('Your branding, your rules'),
        text: msg(
            'Set your name, logo, colours, password policy, school week and more from the settings screen.',
        ),
        icon: Settings2,
    },
    {
        title: msg('Room to grow'),
        text: msg(
            'Run branches, add custom roles built on the defaults, and switch modules into daily use at your own pace.',
        ),
        icon: Building2,
    },
];

/* --------------------------------------------------------------- how it works */

export const steps: { title: string; text: string; icon: LucideIcon }[] = [
    {
        title: msg('Tell us about your school'),
        text: msg(
            'Send an enquiry to arrange a walkthrough and decide which modules to start with.',
        ),
        icon: HeartHandshake,
    },
    {
        title: msg('Set up the academic year'),
        text: msg(
            'Create your year, classes, sections, subjects and bell schedule; the built-in checklist shows what is left.',
        ),
        icon: School,
    },
    {
        title: msg('Import your people'),
        text: msg(
            'Fill the Excel templates for students, parents and staff, review the checks, and import in one go.',
        ),
        icon: FileSpreadsheet,
    },
    {
        title: msg('Invite everyone in'),
        text: msg(
            'Give staff their roles and invite students and parents to the portal by email.',
        ),
        icon: Users,
    },
];

/* ---------------------------------------------------------------- feature tour */

export const tour: {
    id: string;
    label: string;
    title: string;
    text: string;
    points: string[];
    icon: LucideIcon;
    tone: Tone;
}[] = [
    {
        id: 'admissions',
        label: msg('Admissions'),
        title: msg('From enquiry to enrolled, without re-typing'),
        text: msg(
            'Record an application once. When it’s approved, one click creates the student, links the parent and places them in a section.',
        ),
        points: [
            msg('Reuses an existing parent when the phone or email matches'),
            msg('Enforces section capacity and roll numbers'),
            msg('Notifies connected systems through webhooks'),
        ],
        icon: GraduationCap,
        tone: 'navy',
    },
    {
        id: 'attendance',
        label: msg('Attendance'),
        title: msg('Take the register in seconds'),
        text: msg(
            'Teachers mark their own sections. Parents of absent children are emailed automatically when your settings allow it.',
        ),
        points: [
            msg('Teachers see only the sections they teach'),
            msg('Supervisors can review the whole school'),
            msg('Attendance flows into report cards and analytics'),
        ],
        icon: ClipboardCheck,
        tone: 'emerald',
    },
    {
        id: 'fees',
        label: msg('Fees'),
        title: msg('Billing that balances itself'),
        text: msg(
            'Generate invoices for a whole class in one run, apply each student’s concession, and record payments with receipts.',
        ),
        points: [
            msg('Every posting writes a balanced ledger entry'),
            msg('Re-running a batch never double-bills'),
            msg('Parents see their own children’s invoices'),
        ],
        icon: Wallet,
        tone: 'gold',
    },
    {
        id: 'results',
        label: msg('Results'),
        title: msg('Fair results, published when ready'),
        text: msg(
            'Enter marks per paper, compute grades and ranks automatically, then publish with approval.',
        ),
        points: [
            msg('Custom grading scales per school'),
            msg('Students must pass every paper'),
            msg('Printable report cards include attendance'),
        ],
        icon: BookOpen,
        tone: 'violet',
    },
];

/* ---------------------------------------------------------------- use cases */

export const useCases: {
    title: string;
    text: string;
    icon: LucideIcon;
    tone: Tone;
}[] = [
    {
        title: msg('Primary & secondary schools'),
        text: msg(
            'Run admissions, timetables, attendance, exams and fees for one campus from a single system.',
        ),
        icon: School,
        tone: 'navy',
    },
    {
        title: msg('Schools with branches'),
        text: msg(
            'Keep each branch’s records separate while leadership switches between them.',
        ),
        icon: Building2,
        tone: 'emerald',
    },
    {
        title: msg('Growing private schools'),
        text: msg(
            'Replace spreadsheets and paper registers without losing the data you already have.',
        ),
        icon: Rocket,
        tone: 'gold',
    },
];

export const audiences: { role: string; gets: string }[] = [
    {
        role: msg('Owners & principals'),
        gets: msg('Approvals, dashboards, analytics and the full audit trail.'),
    },
    {
        role: msg('Administrators'),
        gets: msg('Admissions, enrolment, users, roles and school settings.'),
    },
    {
        role: msg('Teachers'),
        gets: msg('Their timetable, registers, marks entry and assignments.'),
    },
    {
        role: msg('Accountants'),
        gets: msg('Invoices, payments, expenses, ledger and payroll.'),
    },
    {
        role: msg('Parents & students'),
        gets: msg('Attendance, results, homework, invoices and messages.'),
    },
];

/* ---------------------------------------------------------------- security */

export const securityPoints = [
    msg('Two-factor sign-in and passkeys, which you can make mandatory'),
    msg(
        'National IDs, medical notes, addresses, phones and salaries encrypted at rest',
    ),
    msg('Role-based permissions with privilege-escalation guards'),
    msg('Automatic sign-out on idle, password change or deactivation'),
    msg('Audit log of every change and an activity log of every action'),
    msg('Rate-limited sign-in and a strict content security policy'),
];

/* ---------------------------------------------------------------- plans */

export const plans: {
    name: string;
    summary: string;
    /** Leave null to show "Contact us for a quote". */
    price: string | null;
    featured?: boolean;
    includes: string[];
}[] = [
    {
        name: msg('Single campus'),
        summary: msg('Everything one school needs to run day to day.'),
        price: null,
        includes: [
            msg('All modules included'),
            msg('Accounts for staff, students and parents'),
            msg('Excel import for your existing data'),
            msg('Two-factor sign-in and encryption'),
        ],
    },
    {
        name: msg('Multi-branch'),
        summary: msg('For school groups running more than one campus.'),
        price: null,
        featured: true,
        includes: [
            msg('Everything in Single campus'),
            msg('Branch-level records and switching'),
            msg('Custom roles built on the defaults'),
            msg('Analytics and forecasting'),
        ],
    },
    {
        name: msg('Custom & integrations'),
        summary: msg('Connect the ERP to the rest of your systems.'),
        price: null,
        includes: [
            msg('REST API for mobile and partner apps'),
            msg('Signed webhooks for real-time events'),
            msg('Webhook delivery history with automatic retries'),
            msg('Personal API tokens with scoped access'),
        ],
    },
];

/* -------------------------------------------------------------------- FAQ */

export const faqs: { question: string; answer: string }[] = [
    {
        question: msg('Can we bring our existing student and staff data?'),
        answer: msg(
            'Yes. Download the Excel template for students and parents, staff, admission applications or library books, fill it in, and upload it. Every row is checked and problems are listed by row number before anything is saved, and the whole file is saved together or not at all.',
        ),
    },
    {
        question: msg('How is personal information protected?'),
        answer: msg(
            'National IDs, medical notes, addresses, phone numbers, bank details, salaries and private messages are encrypted in the database. People only see what their role permits, sensitive values are masked for everyone else, and every change is written to an audit log.',
        ),
    },
    {
        question: msg('Can parents and students use it?'),
        answer: msg(
            'Yes. Parents and students are invited by email to a portal where they see their own (or their children’s) timetable, attendance, published results, homework, invoices, announcements and messages.',
        ),
    },
    {
        question: msg('Is there a mobile app?'),
        answer: msg(
            'The system works in any modern browser on phones, tablets and computers. It also includes a versioned REST API with token sign-in, so a mobile app can be connected to it.',
        ),
    },
    {
        question: msg('Do you accept online fee payments?'),
        answer: msg(
            'Payments are recorded with receipts and posted to the ledger today. An online payment gateway is not built in yet; ask us about your preferred provider.',
        ),
    },
    {
        question: msg('Can we control who sees what?'),
        answer: msg(
            'Yes. Ten built-in roles cover common jobs, and you can create your own roles based on them. Nobody can grant permissions they don’t hold themselves.',
        ),
    },
    {
        question: msg('How do we get started?'),
        answer: msg(
            'Send an enquiry using the form below to arrange a walkthrough. Setup then follows the built-in checklist: academic year, classes and subjects, then importing your people from Excel.',
        ),
    },
];
