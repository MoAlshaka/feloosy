<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_turns_human_amounts_into_minor_units(): void
    {
        $this->assertSame(123456, Money::toMinor('1234.56'));
        $this->assertSame(123456, Money::toMinor('1,234.56'));
        $this->assertSame(3000, Money::toMinor('30'));
        $this->assertSame(3050, Money::toMinor('30.5'));
        $this->assertSame(-4500, Money::toMinor('-45.00'));
        $this->assertSame(0, Money::toMinor(''));
        $this->assertSame(1235, Money::toMinor('12.345'));
        $this->assertSame(0, Money::toMinor('abc'));
    }

    public function test_it_respects_currencies_with_three_decimals(): void
    {
        $this->assertSame(12345, Money::toMinor('12.345', 3));
        $this->assertSame('12.345', Money::fromMinor(12345, 3));
        $this->assertSame(1234, Money::toMinor('1234', 0));
    }

    public function test_it_renders_minor_units_back(): void
    {
        $this->assertSame('1234.56', Money::fromMinor(123456));
        $this->assertSame('0.05', Money::fromMinor(5));
        $this->assertSame('-12.00', Money::fromMinor(-1200));
        $this->assertSame('1,234.56', Money::format(123456));
    }

    public function test_it_converts_between_currencies_without_floats(): void
    {
        // 100.00 EGP at 0.0204 USD per EGP = 2.04 USD
        $this->assertSame(204, Money::convert(10000, 2, '0.0204', 2));

        // 450.00 USD at 49.15 EGP per USD = 22,117.50 EGP
        $this->assertSame(2_211_750, Money::convert(45000, 2, '49.15', 2));

        // A currency with no minor unit converts cleanly.
        $this->assertSame(49, Money::convert(100, 2, '49.15', 0));
    }

    public function test_rounding_is_half_up(): void
    {
        $this->assertSame(1, (int) Money::roundHalfUp('0.5'));
        $this->assertSame(-1, (int) Money::roundHalfUp('-0.5'));
        $this->assertSame(2, (int) Money::roundHalfUp('1.6'));
    }
}
