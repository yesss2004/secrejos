<?php

namespace Tests\Unit;

use App\Support\MoneyInput;
use PHPUnit\Framework\TestCase;

class MoneyInputTest extends TestCase
{
    public function test_it_normalizes_indonesian_currency_amounts(): void
    {
        foreach ([
            ['25', '25'],
            ['250', '250'],
            ['25.000', '25000'],
            ['1.250.000', '1250000'],
            ['1.250.000,75', '1250000.75'],
            ['1000.50', '1000.50'],
            ['1.2.3', '1.2.3'],
            ['', null],
        ] as [$input, $expected]) {
            $this->assertSame($expected, MoneyInput::normalize($input));
        }
    }
}
