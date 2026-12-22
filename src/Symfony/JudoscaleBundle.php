<?php

namespace Armstrong\Judoscale\Symfony;

use Armstrong\Judoscale\AgentClient;
use Armstrong\Judoscale\QueueTimeCalculator;
use Armstrong\Judoscale\QueueTimeReporter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Reports the queue time of every request.
 */
class JudoscaleBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->setParameter('judoscale.default_agent_address', AgentClient::DEFAULT_ADDRESS);
        $container->register(QueueTimeCalculator::class);
        $container->register(AgentClient::class)
            ->setArguments(['%env(default:judoscale.default_agent_address:JUDOSCALE_AGENT_ADDR)%']);
        $container->register(QueueTimeReporter::class)
            ->setArguments([new Reference(QueueTimeCalculator::class), new Reference(AgentClient::class)]);
        $container->register(QueueTimeListener::class)
            ->setArguments([new Reference(QueueTimeReporter::class)])
            // Early, so that time spent in the app's own listeners isn't counted as waiting.
            ->addTag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'priority' => 1024]);
    }
}
