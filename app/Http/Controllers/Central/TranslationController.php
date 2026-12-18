<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\PlatformAuditLog;
use App\Models\Central\TranslationSuggestion;
use App\Services\Localization\Locales;
use App\Services\Localization\TranslationCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform console: how far each language is translated and reviewed, and the wordings
 * people suggested. Approved ones are written into the files by lang:apply-suggestions.
 */
class TranslationController extends Controller
{
    public function index(Request $request, Locales $locales, TranslationCatalog $catalog): Response
    {
        $filters = $request->validate([
            'locale' => ['nullable', 'string', Rule::in(array_keys($locales->all()))],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'applied'])],
        ]);
        $total = count($catalog->keys());
        $reviewedKeys = TranslationSuggestion::query()->whereIn('status', ['approved', 'applied'])->whereNotNull('key_hash')
            ->selectRaw('locale, count(distinct key_hash) as reviewed')->groupBy('locale')->pluck('reviewed', 'locale');
        $pending = TranslationSuggestion::query()->where('status', 'pending')->selectRaw('locale, count(*) as pending')->groupBy('locale')->pluck('pending', 'locale');

        $languages = [];

        foreach ($locales->all() as $code => $locale) {
            if ($locale['pseudo'] ?? false) {
                continue;
            }

            $languages[] = [
                'code' => $code,
                'name' => $locale['name'],
                'native' => $locale['native'],
                'status' => $locale['status'],
                'tier' => $locale['tier'],
                'offered' => $locales->isAvailable($code),
                'completion' => $catalog->completion($code),
                // A language reviewed by a native speaker counts whole; a machine one by its approved fixes.
                'review' => $locale['tier'] === 'reviewed' || $total === 0 ? 100.0 : round(min($total, (int) ($reviewedKeys[$code] ?? 0)) / $total * 100, 1),
                'pending' => (int) ($pending[$code] ?? 0),
            ];
        }

        $suggestions = TranslationSuggestion::query()
            ->with('tenant:id,name')
            ->where('status', $filters['status'] ?? 'pending')
            ->when($filters['locale'] ?? null, fn ($query, string $locale) => $query->where('locale', $locale))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('platform/translations/index', [
            'languages' => $languages,
            'suggestions' => [
                'data' => $suggestions->getCollection()->map(fn (TranslationSuggestion $suggestion): array => [
                    'id' => $suggestion->id,
                    'locale' => $suggestion->locale,
                    'english' => $suggestion->key,
                    'shown_text' => $suggestion->shown_text,
                    'suggestion' => $suggestion->suggestion,
                    'page' => $suggestion->page,
                    'tenant' => $suggestion->tenant?->name,
                    'status' => $suggestion->status,
                    'created_at' => $suggestion->created_at?->toIso8601String(),
                ])->values()->all(),
                'meta' => [
                    'current_page' => $suggestions->currentPage(),
                    'from' => $suggestions->firstItem(),
                    'last_page' => $suggestions->lastPage(),
                    'per_page' => $suggestions->perPage(),
                    'to' => $suggestions->lastItem(),
                    'total' => $suggestions->total(),
                    'links' => $suggestions->linkCollection()->all(),
                ],
            ],
            'filters' => ['locale' => $filters['locale'] ?? null, 'status' => $filters['status'] ?? 'pending'],
        ]);
    }

    public function update(Request $request, TranslationSuggestion $suggestion): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);

        $suggestion->forceFill([
            'status' => $validated['status'],
            'reviewed_by' => $request->user('platform')?->getAuthIdentifier(),
            'reviewed_at' => now(),
        ])->save();
        PlatformAuditLog::record("translation_suggestion.{$validated['status']}", $suggestion->tenant, ['locale' => $suggestion->locale], $suggestion);

        Inertia::flash('toast', ['type' => 'success', 'message' => $validated['status'] === 'approved' ? __('Suggestion approved.') : __('Suggestion rejected.')]);

        return back();
    }
}
