<?php

namespace Armstrong\Judoscale\Tests;

use Armstrong\Judoscale\QueueTimeCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QueueTimeCalculatorTest extends TestCase
{
    private const NOW = 1706557668.250;

    #[DataProvider('headers')]
    public function testCalculate(?string $header, ?int $expected): void
    {
        self::assertSame($expected, (new QueueTimeCalculator())->calculate($header, self::NOW));
    }

    public static function headers(): iterable
    {
        yield 'milliseconds' => ['1706557668200', 50];
        yield 'microseconds' => ['1706557668200000', 50];
        yield 'nanoseconds' => ['1706557668200000000', 50];
        yield 'fractional seconds' => ['1706557668.200', 50];
        yield 'NGINX prefix' => ['t=1706557668.200', 50];
        yield 'surrounding spaces' => [' 1706557668200 ', 50];
        yield 'clock ahead of ours' => ['1706557668300', 0];
        yield 'missing' => [null, null];
        yield 'empty' => ['', null];
        yield 'not a time' => ['soon', null];
        yield 'too small to be a time' => ['12345', null];
        yield 'negative' => ['-1706557668200', null];
    }
}
