<?php

namespace App\Enums;

enum SubjectType: string
{
    case Core = 'core';
    case Elective = 'elective';
    case Extracurricular = 'extracurricular';

    public function label(): string
    {
        return match ($this) {
            self::Core => __('Core'),
            self::Elective => __('Elective'),
            self::Extracurricular => __('Extracurricular'),
        };
    }
}
