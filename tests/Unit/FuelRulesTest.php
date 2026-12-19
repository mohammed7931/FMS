<?php

namespace Tests\Unit;

use App\Support\FuelQuantity;
use App\Support\StockTimeline;
use PHPUnit\Framework\TestCase;

final class FuelRulesTest extends TestCase
{
    public function test_exact_decimal_quantity(): void
    {
        $this->assertSame(1, FuelQuantity::parse('0.01'));
        $this->assertSame(12345, FuelQuantity::parse('123.45'));
        $this->assertSame(120, FuelQuantity::parse('1.2'));
        $this->assertSame(99999999999, FuelQuantity::parse('999999999.99'));
    }

    public function test_invalid_input_preview(): void
    {
        foreach (['', '0', '-1', '0.001', '1e2', '1000000000', '1.234'] as $value) {
            $this->assertSame(0, FuelQuantity::preview($value));
        }
    }

    public function test_historical_deficit_even_when_current_balance_is_positive(): void
    {
        $this->assertSame('2026-12-02', StockTimeline::firstDeficit([
            '2026-12-03' => 1000, '2026-12-02' => -600, '2026-12-01' => 500,
        ]));
        $this->assertNull(StockTimeline::firstDeficit(['2026-12-02' => -500, '2026-12-01' => 500]));
    }
}
