<?php

use Illuminate\Support\Facades\File;

/*
 * Layouts must also work right to left (Arabic, Persian, Urdu, Hebrew). Tailwind's
 * logical classes (ms-, pe-, start-, text-end, border-s, rounded-e) follow the page's
 * direction; the physical ones (ml-, pr-, left-, text-right) do not.
 */

/** Physical classes that are right in both directions, and why. */
const PHYSICAL_ALLOWED = [
    '/^-?(left|right)-(1\/2|\[50%\])$/' => 'Centring: half way is the same from either side.',
    '/^data-\[side=(left|right)\]:/' => 'Radix places popovers on a physical side and says which.',
];

/** @return list<string> */
function physicalClasses(string $source): array
{
    preg_match_all('/(?<=[\s"\'`{(])([^\s"\'`{}()]*:)?!?(-?(?:m[lr]|p[lr]|left|right|scroll-[mp][lr])-[^\s"\'`{}]+|text-(?:left|right)|(?:border|rounded)-(?:[lr]|[tb][lr])(?:-[^\s"\'`{}]+)?|slide-(?:in-from|out-to)-(?:left|right)(?:-[^\s"\'`{}]+)?)(?=[\s"\'`})])/', $source, $matches);

    return array_values(array_filter($matches[0], function (string $class): bool {
        $utility = preg_replace('/^.*:/', '', $class) ?? $class;

        foreach (array_keys(PHYSICAL_ALLOWED) as $pattern) {
            if (preg_match($pattern, $utility) === 1 || preg_match($pattern, $class) === 1) {
                return false;
            }
        }

        return true;
    }));
}

test('the interface uses logical classes so layouts mirror right to left', function () {
    $found = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        $path = str_replace(resource_path('js').'/', '', $file->getPathname());

        if (! in_array($file->getExtension(), ['ts', 'tsx'], true) || preg_match('#^(actions|routes|wayfinder)/#', $path) === 1) {
            continue;
        }

        foreach (physicalClasses($file->getContents()) as $class) {
            $found[] = "{$path}: {$class}";
        }
    }

    expect($found)->toBe([], 'Use the logical class instead (ms-, me-, ps-, pe-, start-, end-, text-start, text-end, border-s, border-e, rounded-s, rounded-e).');
});

test('the check catches physical classes and lets logical ones through', function () {
    expect(physicalClasses('<div className="ml-2 md:pr-4 text-right -left-3 border-l rounded-tr-md hover:slide-in-from-left-2">'))
        ->toBe(['ml-2', 'md:pr-4', 'text-right', '-left-3', 'border-l', 'rounded-tr-md', 'hover:slide-in-from-left-2'])
        ->and(physicalClasses('<div className="ms-2 pe-4 text-end start-0 border-s rounded-se-md left-1/2 data-[side=left]:slide-in-from-right-2 border-b text-lg">'))
        ->toBe([]);
});

test('every language has a direction and a font that exists', function () {
    foreach (config('locales.supported') as $code => $locale) {
        expect($locale['direction'])->toBeIn(['ltr', 'rtl'], $code)
            ->and(resource_path("css/fonts/{$locale['font']}.css"))->toBeFile();
    }
});

test('a right-to-left language turns the page around and loads its script font', function () {
    withTranslations(['ar' => ['Language' => 'اللغة']]);

    $this->withHeader('Accept-Language', 'ar')
        ->get('/login')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('data-font="arabic"', false)
        ->assertInertia(fn ($page) => $page->where('locale.direction', 'rtl')->where('locale.font', 'arabic'));
});
