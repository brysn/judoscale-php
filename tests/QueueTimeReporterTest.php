<?php

namespace Armstrong\Judoscale\Tests;

use Armstrong\Judoscale\AgentClient;
use Armstrong\Judoscale\QueueTimeCalculator;
use Armstrong\Judoscale\QueueTimeReporter;
use PHPUnit\Framework\TestCase;

class QueueTimeReporterTest extends TestCase
{
    public function testSendsTheQueueTimeAndReturnsIt(): void
    {
        $calculator = $this->createMock(QueueTimeCalculator::class);
        $calculator->expects(self::once())->method('calculate')->with('header')->willReturn(50);
        $agent = $this->createMock(AgentClient::class);
        $agent->expects(self::once())->method('send')->with(50);

        self::assertSame(50, (new QueueTimeReporter($calculator, $agent))->report('header'));
    }

    public function testSendsNothingWithoutAQueueTime(): void
    {
        $agent = $this->createMock(AgentClient::class);
        $agent->expects(self::never())->method('send');

        self::assertNull((new QueueTimeReporter(new QueueTimeCalculator(), $agent))->report(null));
    }
}
