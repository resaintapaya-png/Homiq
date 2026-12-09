<?php

namespace Tests\Unit;

use App\Support\Money;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_pesos_with_two_decimals_and_thousands_separators(): void
    {
        $this->assertSame('₱3,500.00', Money::format(3500));
        $this->assertSame('₱3,500.00', Money::format('3500.00'));
        $this->assertSame('₱1,234,567.89', Money::format(1234567.891));
        $this->assertSame('₱0.50', Money::format(0.5));
    }

    public function test_formats_zero_null_and_negative_amounts(): void
    {
        $this->assertSame('₱0.00', Money::format(0));
        $this->assertSame('₱0.00', Money::format(null));
        $this->assertSame('−₱250.00', Money::format(-250));
    }
}
