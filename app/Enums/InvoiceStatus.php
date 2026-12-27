<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Issued => 'Issued',
            self::Void => 'Void',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'badge badge-neutral',
            self::Issued => 'badge badge-success',
            self::Void => 'badge badge-danger',
        };
    }
}
