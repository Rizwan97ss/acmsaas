import { existsSync, readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import type { Cookie, Page } from '@playwright/test';

/*
 * Every language's script on the main pages: no script errors, the right direction and
 * font, nothing wider than the screen, and no text left in English. Screenshots of every
 * page are attached to the report (CI keeps them as an artifact).
 */

type Language = { dir: 'ltr' | 'rtl'; font: string };

const LANGUAGES: Record<string, Language> = {
    en: { dir: 'ltr', font: 'latin' },
    ar: { dir: 'rtl', font: 'arabic' },
    hi: { dir: 'ltr', font: 'devanagari' },
    'zh-Hans': { dir: 'ltr', font: 'chinese-simplified' },
    th: { dir: 'ltr', font: 'thai' },
    de: { dir: 'ltr', font: 'latin' },
    'en-XA': { dir: 'ltr', font: 'latin' },
    'ar-XB': { dir: 'rtl', font: 'latin' },
};

const PAGES: Record<string, string[]> = {
    'school.admin@example.com': [
        '/dashboard',
        '/people/students',
        '/people/students/create',
        '/academics/timetable',
        '/academics/attendance',
        '/finance/invoices',
        '/hr/payroll',
        '/communication/events',
        '/records/certificates',
        '/reports',
        '/admin/settings',
        '/admin/translations',
        '/settings/preferences',
    ],
    'parent@example.com': ['/dashboard'],
};

const PASSWORD = process.env.SMOKE_PASSWORD ?? 'password';

/**
 * Shown in English on purpose: demo data that happens to match a text of the app, and
 * day and month names the browser writes in English for the test languages.
 */
const NOT_TEXTS = new Set([
    'Period 1',
    'Break',
    'English',
    'Mathematics',
    'Science',
    'Mon',
    'Tue',
    'Wed',
    'Thu',
    'Fri',
    'Sat',
    'Sun',
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
]);

const wanted = (process.env.SMOKE_LOCALES ?? Object.keys(LANGUAGES).join(','))
    .split(',')
    .map((code) => code.trim())
    .filter((code) => code in LANGUAGES);

/** The English texts of the app, to notice one shown untranslated. */
function englishTexts(locale: string): Set<string> {
    const file = (code: string): Record<string, string> =>
        existsSync(`lang/${code}.json`)
            ? (JSON.parse(readFileSync(`lang/${code}.json`, 'utf8')) as Record<
                  string,
                  string
              >)
            : {};
    const english = file('en');
    const translated = file(locale);

    return new Set(
        Object.entries(english)
            .filter(
                ([key, text]) =>
                    // Only plain sentences: a placeholder changes what is shown.
                    !/[{:]/.test(text) &&
                    /[A-Za-z]{3}/.test(text) &&
                    translated[key] !== undefined &&
                    translated[key] !== text,
            )
            .map(([, text]) => text),
    );
}

/** Sessions by user: the sign-in form allows only a few attempts a minute. */
const sessions = new Map<string, Cookie[]>();

async function signIn(
    page: Page,
    email: string,
    locale: string,
): Promise<void> {
    const saved = sessions.get(email);

    if (saved) {
        await page.context().addCookies(saved);
        await page.goto('/dashboard');
    }

    if (!saved || new URL(page.url()).pathname.startsWith('/login')) {
        await page.goto('/login');
        await page.fill('input[type=email]', email);
        await page.fill('input[type=password]', PASSWORD);
        await page.locator('button[type=submit]').first().click();
        await page.waitForURL((url) => !url.pathname.startsWith('/login'), {
            timeout: 20_000,
        });
        sessions.set(email, await page.context().cookies());
    }

    const status = await page.evaluate(async (code) => {
        const token = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );
        const response = await fetch('/locale', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': token,
                Accept: 'application/json',
            },
            body: JSON.stringify({ locale: code }),
            // The answer is a redirect back; following it would repeat the PUT.
            redirect: 'manual',
        });

        return response.type === 'opaqueredirect' ? 302 : response.status;
    }, locale);
    expect(status, `choosing ${locale}`).toBeLessThan(400);
}

/** Visible texts that are exactly an English text of the app. */
async function untranslated(
    page: Page,
    english: Set<string>,
): Promise<string[]> {
    const shown = await page.evaluate(() => {
        const texts: string[] = [];
        const walker = document.createTreeWalker(
            document.body,
            NodeFilter.SHOW_TEXT,
        );

        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            const element = node.parentElement;

            if (
                !element ||
                element.closest('script, style, [translate="no"], [lang="en"]')
            ) {
                continue;
            }

            const text = node.textContent?.trim() ?? '';

            if (text !== '' && element.getClientRects().length > 0) {
                texts.push(text);
            }
        }

        for (const element of document.querySelectorAll<HTMLElement>(
            '[placeholder], [aria-label], [title]',
        )) {
            for (const name of ['placeholder', 'aria-label', 'title']) {
                const value = element.getAttribute(name)?.trim();

                if (value) {
                    texts.push(value);
                }
            }
        }

        return texts;
    });

    return [
        ...new Set(
            shown.filter((text) => english.has(text) && !NOT_TEXTS.has(text)),
        ),
    ];
}

for (const locale of wanted) {
    test.describe(locale, () => {
        const language = LANGUAGES[locale];
        const english =
            locale === 'en' ? new Set<string>() : englishTexts(locale);

        test.skip(
            locale !== 'en' && !existsSync(`lang/${locale}.json`),
            `lang/${locale}.json is missing: run "php artisan lang:check --write" or "TRANSLATION_DRIVER=fake php artisan lang:translate ${locale}"`,
        );

        test('sign-in page', async ({ page }, info) => {
            await page.goto(`/login?lang=${locale}`);
            await expect(page.locator('html')).toHaveAttribute(
                'dir',
                language.dir,
            );
            await expect(page.locator('html')).toHaveAttribute(
                'data-font',
                language.font,
            );
            await check(page, info, 'login', english);
        });

        for (const [email, paths] of Object.entries(PAGES)) {
            test(email.split('@')[0], async ({ page }, info) => {
                const errors: string[] = [];
                page.on('pageerror', (error) => errors.push(error.message));

                await signIn(page, email, locale);

                for (const path of paths) {
                    const response = await page.goto(path);
                    expect(response?.status(), path).toBeLessThan(400);
                    await page.waitForLoadState('networkidle');
                    await expect(page.locator('html'), path).toHaveAttribute(
                        'dir',
                        language.dir,
                    );
                    await check(page, info, path, english);
                }

                expect(errors, 'script errors').toEqual([]);
            });
        }
    });
}

async function check(
    page: Page,
    info: {
        attach: (
            name: string,
            options: { body: Buffer; contentType: string },
        ) => Promise<void>;
    },
    name: string,
    english: Set<string>,
): Promise<void> {
    await info.attach(name, {
        body: await page.screenshot({ fullPage: true }),
        contentType: 'image/png',
    });

    const overflow = await page.evaluate(
        () =>
            document.documentElement.scrollWidth -
            document.documentElement.clientWidth,
    );
    expect
        .soft(overflow, `${name} is wider than the screen`)
        .toBeLessThanOrEqual(0);
    expect
        .soft(await untranslated(page, english), `${name} shows English texts`)
        .toEqual([]);
}
