import { Link, usePage } from '@inertiajs/react';
import {
    Activity,
    Award,
    Banknote,
    Bell,
    BookMarked,
    BookOpen,
    BookOpenText,
    Boxes,
    Briefcase,
    Building,
    Building2,
    Bus,
    CalendarDays,
    CalendarRange,
    CalendarX,
    ClipboardCheck,
    ClipboardList,
    Coins,
    Download,
    FileQuestion,
    FileSpreadsheet,
    FileText,
    FileUp,
    FolderOpen,
    GraduationCap,
    HandCoins,
    HeartHandshake,
    History,
    IdCard,
    Inbox,
    Landmark,
    Languages,
    LayoutGrid,
    Library,
    LifeBuoy,
    LineChart,
    ListChecks,
    Megaphone,
    MessagesSquare,
    NotebookPen,
    Plane,
    ReceiptText,
    Settings2,
    ShieldCheck,
    Sparkles,
    UserRound,
    Users,
    Video,
    Wallet,
    Webhook,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import SchoolSwitcher from '@/components/school-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import SuggestFix from '@/components/locale/suggest-fix';
import { useTranslation } from '@/hooks/use-translation';
import type { Translate } from '@/lib/i18n';
import { dashboard, help } from '@/routes';
import { index as organization } from '@/routes/admin/organization';
import { index as hostels } from '@/routes/operations/hostels';
import { index as idCards } from '@/routes/people/id-cards';
import { index as learn } from '@/routes/learn';
import { dashboard as learningDashboard } from '@/routes/learning';
import { index as learningCourses } from '@/routes/learning/courses';
import { index as liveClasses } from '@/routes/learning/live-classes';
import { index as quizzes } from '@/routes/learning/quizzes';
import { index as onlineExams } from '@/routes/academics/online-exams';
import { index as questionBank } from '@/routes/academics/question-bank';
import { index as myExams } from '@/routes/exams/my';
import { insights } from '@/routes/analytics';
import { index as imports } from '@/routes/imports';
import { index as announcements } from '@/routes/communication/announcements';
import { index as events } from '@/routes/communication/events';
import { index as messages } from '@/routes/communication/messages';
import { index as libraryBooks } from '@/routes/library/books';
import { index as libraryLoans } from '@/routes/library/loans';
import { index as inventory } from '@/routes/operations/inventory';
import { index as transport } from '@/routes/operations/transport';
import { index as certificates } from '@/routes/records/certificates';
import { index as documents } from '@/routes/records/documents';
import { index as reports } from '@/routes/reports';
import { progress } from '@/routes/academics';
import { overview as accounting } from '@/routes/finance/accounting';
import { index as expenses } from '@/routes/finance/expenses';
import { index as feeItems } from '@/routes/finance/fee-items';
import { index as invoices } from '@/routes/finance/invoices';
import { index as payments } from '@/routes/finance/payments';
import { mine as myLeave, requests as leaveRequests } from '@/routes/hr/leave';
import { index as payroll, mine as myPayslips } from '@/routes/hr/payroll';
import { index as academicYears } from '@/routes/academics/academic-years';
import { index as assignments } from '@/routes/academics/assignments';
import { index as attendance } from '@/routes/academics/attendance';
import { index as exams } from '@/routes/academics/exams';
import { index as gradeScales } from '@/routes/academics/grade-scales';
import { index as classes } from '@/routes/academics/classes';
import { edit as periods } from '@/routes/academics/periods';
import { index as subjects } from '@/routes/academics/subjects';
import { index as timetable } from '@/routes/academics/timetable';
import { index as activityLogs } from '@/routes/admin/activity-logs';
import { index as inquiries } from '@/routes/admin/inquiries';
import { index as translations } from '@/routes/admin/translations';
import { index as auditLogs } from '@/routes/admin/audit-logs';
import { index as roles } from '@/routes/admin/roles';
import { index as schools } from '@/routes/admin/schools';
import { index as settings } from '@/routes/admin/settings';
import { index as users } from '@/routes/admin/users';
import { index as webhooks } from '@/routes/admin/webhooks';
import { index as admissions } from '@/routes/people/admissions';
import { index as guardians } from '@/routes/people/guardians';
import { index as staff } from '@/routes/people/staff';
import { index as students } from '@/routes/people/students';
import type { NavGroup } from '@/types';

/**
 * Sidebar navigation. Each module adds its group here; items declare the
 * permissions that reveal them, and NavMain hides what the user cannot use.
 */
function navGroups(
    t: Translate,
    singleInstitute: boolean,
    learning: boolean,
): NavGroup[] {
    return [
        {
            title: t('Overview'),
            tone: 'sky',
            items: [
                { title: t('Dashboard'), href: dashboard(), icon: LayoutGrid },
                {
                    title: t('My progress'),
                    href: progress(),
                    icon: Sparkles,
                    audience: 'portal',
                },
                { title: t('Help & guide'), href: help(), icon: LifeBuoy },
            ],
        },
        ...(learning
            ? [
                  {
                      title: t('Learning'),
                      tone: 'amber' as const,
                      items: [
                          {
                              title: t('My learning'),
                              href: learn(),
                              icon: GraduationCap,
                              audience: 'portal' as const,
                              permissions: ['courses.view'],
                          },
                          {
                              title: t('Learning overview'),
                              href: learningDashboard(),
                              icon: LineChart,
                              audience: 'staff' as const,
                              permissions: ['courses.create'],
                          },
                          {
                              title: t('Courses'),
                              href: learningCourses(),
                              icon: BookOpenText,
                              audience: 'staff' as const,
                              permissions: ['courses.create'],
                          },
                          {
                              title: t('Live classes'),
                              href: liveClasses(),
                              icon: Video,
                              audience: 'staff' as const,
                              permissions: ['live_classes.create'],
                          },
                          {
                              title: t('Quizzes & tests'),
                              href: quizzes(),
                              icon: ListChecks,
                              audience: 'staff' as const,
                              permissions: ['quizzes.create'],
                          },
                      ],
                  },
              ]
            : []),
        {
            title: t('People'),
            tone: 'emerald',
            items: [
                {
                    title: t('Students'),
                    href: students(),
                    icon: UserRound,
                    permissions: ['students.view'],
                },
                {
                    title: t('Guardians'),
                    href: guardians(),
                    icon: HeartHandshake,
                    permissions: ['guardians.view'],
                },
                {
                    title: t('Admissions'),
                    href: admissions(),
                    icon: ClipboardList,
                    permissions: ['admissions.view'],
                },
                {
                    title: t('Staff'),
                    href: staff(),
                    icon: Briefcase,
                    permissions: ['employees.view', 'teachers.view'],
                },
                {
                    title: t('ID cards'),
                    href: idCards(),
                    icon: IdCard,
                    audience: 'staff',
                    permissions: [
                        'students.view',
                        'guardians.view',
                        'employees.view',
                        'teachers.view',
                    ],
                },
                {
                    title: t('Bulk import'),
                    href: imports(),
                    icon: FileUp,
                    permissions: [
                        'students.create',
                        'employees.create',
                        'teachers.create',
                        'admissions.create',
                        'library.create',
                    ],
                },
            ],
        },
        {
            title: t('Academics'),
            tone: 'amber',
            items: [
                {
                    title: t('Timetable'),
                    href: timetable(),
                    icon: CalendarDays,
                    permissions: ['timetables.view'],
                },
                {
                    title: t('Attendance'),
                    href: attendance(),
                    icon: ClipboardCheck,
                    permissions: ['attendance.create', 'attendance.approve'],
                    audience: 'staff',
                },
                {
                    title: t('Assignments'),
                    href: assignments(),
                    icon: NotebookPen,
                    permissions: ['assignments.view'],
                },
                {
                    title: t('Exams & results'),
                    href: exams(),
                    icon: FileText,
                    permissions: ['exams.view'],
                    audience: 'staff',
                },
                {
                    title: t('Online exams'),
                    href: onlineExams(),
                    icon: FileQuestion,
                    permissions: ['online_exams.view'],
                    audience: 'staff',
                },
                {
                    title: t('Question bank'),
                    href: questionBank(),
                    icon: Library,
                    permissions: ['question_bank.view'],
                    audience: 'staff',
                },
                {
                    title: t('My exams'),
                    href: myExams(),
                    icon: FileQuestion,
                    permissions: ['online_exams.view'],
                    audience: 'portal',
                },
                {
                    title: t('Classes & sections'),
                    href: classes(),
                    icon: GraduationCap,
                    permissions: ['classes.view'],
                },
                {
                    title: t('Subjects'),
                    href: subjects(),
                    icon: BookOpen,
                    permissions: ['subjects.view'],
                },
                {
                    title: t('Academic years'),
                    href: academicYears(),
                    icon: CalendarRange,
                    permissions: ['academic_years.view'],
                },
                {
                    title: t('Bell schedule'),
                    href: periods(),
                    icon: Bell,
                    permissions: ['timetables.view'],
                    audience: 'staff',
                },
                {
                    title: t('Grading scales'),
                    href: gradeScales(),
                    icon: Award,
                    permissions: ['grades.approve'],
                    audience: 'staff',
                },
            ],
        },
        {
            title: t('Finance'),
            tone: 'emerald',
            items: [
                {
                    title: t('Invoices'),
                    href: invoices(),
                    icon: ReceiptText,
                    permissions: ['invoices.view'],
                },
                {
                    title: t('Payments'),
                    href: payments(),
                    icon: Banknote,
                    permissions: ['payments.view'],
                    audience: 'staff',
                },
                {
                    title: t('Fee structure'),
                    href: feeItems(),
                    icon: Coins,
                    permissions: ['fees.view'],
                    audience: 'staff',
                },
                {
                    title: t('Expenses'),
                    href: expenses(),
                    icon: Wallet,
                    permissions: ['expenses.view'],
                    audience: 'staff',
                },
                {
                    title: t('Accounting'),
                    href: accounting(),
                    icon: Landmark,
                    permissions: ['accounting.view'],
                    audience: 'staff',
                },
            ],
        },
        {
            title: t('HR'),
            tone: 'violet',
            items: [
                {
                    title: t('My leave'),
                    href: myLeave(),
                    icon: Plane,
                    audience: 'staff',
                },
                {
                    title: t('My payslips'),
                    href: myPayslips(),
                    icon: FileSpreadsheet,
                    audience: 'staff',
                },
                {
                    title: t('Leave requests'),
                    href: leaveRequests(),
                    icon: CalendarX,
                    permissions: ['leaves.approve'],
                    audience: 'staff',
                },
                {
                    title: t('Payroll'),
                    href: payroll(),
                    icon: HandCoins,
                    permissions: ['payroll.view'],
                    audience: 'staff',
                },
            ],
        },
        {
            title: t('Library'),
            tone: 'amber',
            items: [
                {
                    title: t('Catalogue'),
                    href: libraryBooks(),
                    icon: Library,
                    permissions: ['library.view'],
                },
                {
                    title: t('Loans'),
                    href: libraryLoans(),
                    icon: BookMarked,
                    permissions: ['library.view'],
                },
            ],
        },
        {
            title: t('Operations'),
            tone: 'sky',
            items: [
                {
                    title: t('Transport'),
                    href: transport(),
                    icon: Bus,
                    permissions: ['transport.view'],
                },
                {
                    title: t('Inventory'),
                    href: inventory(),
                    icon: Boxes,
                    permissions: ['inventory.view'],
                    audience: 'staff',
                },
                {
                    title: t('Hostels'),
                    href: hostels(),
                    icon: Building,
                    permissions: ['hostels.view'],
                    audience: 'staff',
                },
                {
                    title: t('Documents'),
                    href: documents(),
                    icon: FolderOpen,
                    permissions: ['documents.view'],
                },
                {
                    title: t('Certificates'),
                    href: certificates(),
                    icon: Award,
                    permissions: ['certificates.view'],
                },
            ],
        },
        {
            title: t('Communication'),
            tone: 'pink',
            items: [
                {
                    title: t('Announcements'),
                    href: announcements(),
                    icon: Megaphone,
                    permissions: ['announcements.view'],
                },
                {
                    title: t('Calendar'),
                    href: events(),
                    icon: CalendarDays,
                    permissions: ['events.view'],
                },
                {
                    title: t('Messages'),
                    href: messages(),
                    icon: MessagesSquare,
                    permissions: ['messages.view'],
                },
            ],
        },
        {
            title: t('Insights'),
            tone: 'sky',
            items: [
                {
                    title: t('Insights'),
                    href: insights(),
                    icon: LineChart,
                    permissions: ['analytics.view'],
                    audience: 'staff',
                },
                {
                    title: t('Reports & exports'),
                    href: reports(),
                    icon: Download,
                    permissions: ['reports.export'],
                    audience: 'staff',
                },
            ],
        },
        {
            title: t('Administration'),
            tone: 'pink',
            items: [
                {
                    title: singleInstitute
                        ? t('Institute profile')
                        : t('Schools'),
                    href: schools(),
                    icon: Building2,
                    permissions: ['schools.view'],
                },
                {
                    title: t('Users'),
                    href: users(),
                    icon: Users,
                    permissions: ['users.view'],
                },
                {
                    title: t('Roles & permissions'),
                    href: roles(),
                    icon: ShieldCheck,
                    permissions: ['roles.view'],
                },
                {
                    title: t('Settings'),
                    href: settings(),
                    icon: Settings2,
                    permissions: ['settings.view'],
                },
                {
                    title: t('Wording'),
                    href: translations(),
                    icon: Languages,
                    permissions: ['translations.view'],
                },
                {
                    title: t('Management body'),
                    href: organization(),
                    icon: Landmark,
                    permissions: ['organization.view'],
                },
                {
                    title: t('Audit log'),
                    href: auditLogs(),
                    icon: History,
                    permissions: ['audit_logs.view'],
                },
                {
                    title: t('Activity log'),
                    href: activityLogs(),
                    icon: Activity,
                    permissions: ['audit_logs.view'],
                },
                {
                    title: t('Website enquiries'),
                    href: inquiries(),
                    icon: Inbox,
                    permissions: ['inquiries.view'],
                },
                {
                    title: t('Webhooks'),
                    href: webhooks(),
                    icon: Webhook,
                    permissions: ['integrations.view'],
                },
            ],
        },
    ];
}

export function AppSidebar() {
    const { t } = useTranslation();
    const { tenant, features } = usePage().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SchoolSwitcher />
            </SidebarHeader>

            <SidebarContent className="gap-4">
                {navGroups(
                    t,
                    tenant?.mode !== 'multi',
                    features?.learning ?? false,
                ).map((group) => (
                    <NavMain
                        key={group.title}
                        label={group.title}
                        tone={group.tone}
                        items={group.items}
                    />
                ))}
            </SidebarContent>

            <SidebarFooter>
                <SuggestFix />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
