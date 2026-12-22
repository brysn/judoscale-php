<?php

namespace Armstrong\Judoscale\Tests\Symfony;

use Armstrong\Judoscale\Symfony\JudoscaleBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new JudoscaleBundle()];
    }

    public function show(Request $request): JsonResponse
    {
        return new JsonResponse($request->attributes->get('_judoscale_queue_time'));
    }

    public function getProjectDir(): string
    {
        return sys_get_temp_dir() . '/judoscale-php-' . self::VERSION;
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'http_method_override' => false]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('show', '/')->controller('kernel::show');
    }
}
