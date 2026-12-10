<?php

namespace App\Enums;

enum ServiceType: string
{
    case Top = 'top';
    case Urgent = 'urgent';
    case Badge = 'badge';

    public function label(): string
    {
        return match ($this) {
            self::Top => 'ТОП', self::Urgent => 'Срочно', self::Badge => 'Редкость',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Top => '↑', self::Urgent => 'ϟ', self::Badge => '◆'
        };
    }
}
