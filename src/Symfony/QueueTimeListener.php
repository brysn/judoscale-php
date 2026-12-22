<?php

namespace Armstrong\Judoscale\Symfony;

use Armstrong\Judoscale\QueueTimeReporter;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class QueueTimeListener
{
    /** Request attribute holding the queue time in milliseconds, for apps that want to use it too. */
    public const ATTRIBUTE = '_judoscale_queue_time';

    public function __construct(private readonly QueueTimeReporter $reporter)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $queueTime = $this->reporter->report($request->headers->get('X-Request-Start'));
        if (null !== $queueTime) {
            $request->attributes->set(self::ATTRIBUTE, $queueTime);
        }
    }
}
