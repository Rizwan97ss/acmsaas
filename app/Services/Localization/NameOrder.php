<?php

namespace App\Services\Localization;

use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;

/**
 * Whether a school writes the family name first (Khan Sara) or last (Sara Khan).
 * Scoped: it remembers each school's choice for one request only.
 */
class NameOrder
{
    /** @var array<int, bool> */
    private array $familyFirst = [];

    public function __construct(private SettingsService $settings, private CurrentSchool $currentSchool) {}

    public function join(string $given, string $family, ?int $schoolId): string
    {
        // A record loaded without its school_id is one of the school being shown.
        $schoolId ??= $this->currentSchool->id();
        $key = $schoolId ?? 0;
        $this->familyFirst[$key] ??= $this->settings->get('localization.name_order', $schoolId) === 'family_first';

        return trim($this->familyFirst[$key] ? "{$family} {$given}" : "{$given} {$family}");
    }
}
