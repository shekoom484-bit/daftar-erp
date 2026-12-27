<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            'plain decimal' => ['1250.50', 125050],
            'with thousands separator' => ['1,250.50', 125050],
            'whole pounds' => ['300', 30000],
            'with currency text' => ['EGP 300', 30000],
            'empty string' => ['', 0],
            'null' => [null, 0],
        ];
    }

    #[DataProvider('amounts')]
    public function test_it_parses_user_input_into_piastres(string|int|null $input, int $expected): void
    {
        $this->assertSame($expected, Money::parse($input));
    }

    public function test_it_formats_piastres_for_display(): void
    {
        $this->assertSame('1,250.50 EGP', Money::format(125050));
        $this->assertSame('0.00 EGP', Money::format(0));
        $this->assertSame('1,250.50', Money::format(125050, false));
    }

    public function test_parsing_then_formatting_round_trips(): void
    {
        $this->assertSame('99.99 EGP', Money::format(Money::parse('99.99')));
    }
}
