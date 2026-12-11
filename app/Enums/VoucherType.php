<?php

namespace App\Enums;

enum VoucherType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return __(match ($this) {
            self::Percent => 'Percentage',
            self::Fixed => 'Fixed amount',
        });
    }
}
