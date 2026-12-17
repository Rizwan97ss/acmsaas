<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Promoted = 'promoted';
    case Repeating = 'repeating';
    case Left = 'left';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::Promoted => __('Promoted'),
            self::Repeating => __('Repeating'),
            self::Left => __('Left|student'),
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
