<?php

namespace App\Enums;

enum CertificateType: string
{
    case Bonafide = 'bonafide';
    case Character = 'character';
    case Transfer = 'transfer';
    case Achievement = 'achievement';

    public function label(): string
    {
        return match ($this) {
            self::Bonafide => __('Bonafide (enrolment)'),
            self::Character => __('Character'),
            self::Transfer => __('Transfer / leaving'),
            self::Achievement => __('Achievement'),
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
