<?php

namespace Armstrong\Judoscale\Tests;

use Armstrong\Judoscale\AgentClient;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;

class AgentClientTest extends TestCase
{
    public function testSendsTheQueueTime(): void
    {
        $agent = new AgentSocket();

        (new AgentClient($agent->address))->send(42);

        self::assertSame('42', $agent->receive());
    }

    #[DoesNotPerformAssertions]
    public function testAStoppedAgentIsHarmless(): void
    {
        $agent = new AgentSocket();
        $client = new AgentClient($agent->address);
        unset($agent);

        $client->send(1);
        $client->send(2);
    }
}
