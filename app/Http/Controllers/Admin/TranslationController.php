<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TranslationOverride;
use App\Services\Localization\Locales;
use App\Services\Localization\MessageSyntax;
use App\Services\Localization\TranslationCatalog;
use App\Services\Localization\TranslationOverrides;
use App\Services\Localization\Translator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The institute's own wording: any text of the interface, in any language, replaced
 * for everyone in the institute ("Pupils" instead of "Students").
 */
class TranslationController extends Controller
{
    public function index(Request $request, Locales $locales, TranslationCatalog $catalog, TranslationOverrides $overrides): Response
    {
        Gate::authorize('translations.view');

        $filters = $request->validate([
            'locale' => ['nullable', 'string', Rule::in(array_keys($locales->available()))],
            'search' => ['nullable', 'string', 'max:100'],
            'changed' => ['nullable', 'boolean'],
        ]);
        $locale = $filters['locale'] ?? app()->getLocale();
        $own = $overrides->for($locale);
        $file = $catalog->file($locale);
        $search = mb_strtolower($filters['search'] ?? '');

        $rows = array_values(array_filter(array_map(fn (string $key): array => [
            'key' => $key,
            'english' => Translator::sourceText($key),
            'context' => str_contains($key, '|') ? substr($key, strpos($key, '|') + 1) : null,
            'shared' => $locale === $locales->source() ? Translator::sourceText($key) : ($file[$key] ?? null),
            'override' => $own[$key] ?? null,
        ], $catalog->keys()), fn (array $row): bool => (! ($filters['changed'] ?? false) || $row['override'] !== null)
            && ($search === '' || str_contains(mb_strtolower($row['english'].' '.$row['shared'].' '.$row['override']), $search))));

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(array_slice($rows, ($page - 1) * 25, 25), count($rows), 25, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return Inertia::render('admin/translations', [
            'texts' => [
                'data' => $paginator->items(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'from' => $paginator->firstItem(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total(),
                    'links' => $paginator->linkCollection()->all(),
                ],
            ],
            // Not "locale": that name is the shared prop the page's language comes from.
            'language' => [
                'code' => $locale,
                'direction' => $locales->direction($locale),
                'completion' => $catalog->completion($locale),
                'changed' => count($own),
            ],
            'locales' => $locales->options(),
            'filters' => ['locale' => $locale, 'search' => $filters['search'] ?? '', 'changed' => (bool) ($filters['changed'] ?? false)],
            'can' => ['edit' => $request->user()->can('translations.edit')],
        ]);
    }

    /**
     * Save the institute's wording for one text. It must keep the text's placeholders.
     */
    public function update(Request $request, Locales $locales, TranslationCatalog $catalog, TranslationOverrides $overrides): RedirectResponse
    {
        Gate::authorize('translations.edit');

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys($locales->available()))],
            'key' => ['required', 'string', Rule::in($catalog->keys())],
            'text' => ['required', 'string', 'max:2000'],
        ]);

        $expected = MessageSyntax::arguments(Translator::sourceText($validated['key']));

        if (MessageSyntax::arguments($validated['text']) !== $expected) {
            throw ValidationException::withMessages(['text' => __('Keep the placeholders of the original: {placeholders}', ['placeholders' => implode(' ', $expected) ?: '—'])]);
        }

        TranslationOverride::query()->updateOrCreate(
            ['locale' => $validated['locale'], 'key_hash' => TranslationOverride::hashOf($validated['key'])],
            ['key' => $validated['key'], 'text' => $validated['text'], 'updated_by' => $request->user()->id],
        );
        $overrides->forget($validated['locale']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Wording saved. Everyone in the institute sees it from their next page.')]);

        return back();
    }

    /**
     * Go back to the shared translation.
     */
    public function destroy(Request $request, Locales $locales, TranslationOverrides $overrides): RedirectResponse
    {
        Gate::authorize('translations.edit');

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys($locales->all()))],
            'key' => ['required', 'string'],
        ]);

        TranslationOverride::query()->where('locale', $validated['locale'])->where('key_hash', TranslationOverride::hashOf($validated['key']))->first()?->delete();
        $overrides->forget($validated['locale']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Back to the shared translation.')]);

        return back();
    }
}
