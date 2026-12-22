<?php

namespace Armstrong\Judoscale;

/**
 * Works out a request's queue time and hands it to the agent.
 */
class QueueTimeReporter
{
    public function __construct(
        private readonly QueueTimeCalculator $calculator,
        private readonly AgentClient $agent,
    ) {
    }

    /**
     * @param string|null $requestStart the X-Request-Start header
     *
     * @return int|null the queue time in milliseconds, or null if the header is missing or unreadable
     */
    public function report(?string $requestStart): ?int
    {
        $queueTime = $this->calculator->calculate($requestStart);
        if (null !== $queueTime) {
            $this->agent->send($queueTime);
        }

        return $queueTime;
    }
}
