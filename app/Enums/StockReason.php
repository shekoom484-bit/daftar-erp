<?php

namespace App\Enums;

enum StockReason: string
{
    case Opening = 'opening';
    case Invoice = 'invoice';
    case InvoiceVoid = 'invoice_void';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening balance',
            self::Invoice => 'Invoice issued',
            self::InvoiceVoid => 'Invoice voided',
            self::Adjustment => 'Manual adjustment',
        };
    }
}
