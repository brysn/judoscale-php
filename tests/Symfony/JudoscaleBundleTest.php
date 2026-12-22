<?php

namespace Armstrong\Judoscale\Tests\Symfony;

use Armstrong\Judoscale\Tests\AgentSocket;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class JudoscaleBundleTest extends TestCase
{
    private AgentSocket $agent;
    private TestKernel $kernel;
    /** @var callable|null */
    private $exceptionHandler;

    protected function setUp(): void
    {
        $this->exceptionHandler = self::currentExceptionHandler();
        $this->agent = new AgentSocket();
        putenv('JUDOSCALE_AGENT_ADDR=' . $this->agent->address);
        $this->kernel = new TestKernel('test', false);
    }

    protected function tearDown(): void
    {
        putenv('JUDOSCALE_AGENT_ADDR');
        $this->kernel->shutdown();
        // Symfony installs its own when it boots and leaves it there.
        while (self::currentExceptionHandler() !== $this->exceptionHandler) {
            restore_exception_handler();
        }
    }

    public function testReportsTheQueueTimeAndSharesItWithTheApp(): void
    {
        $content = $this->handle(HttpKernelInterface::MAIN_REQUEST);

        self::assertEqualsWithDelta(1000, (int) $content, 900);
        self::assertSame($content, $this->agent->receive());
    }

    public function testIgnoresSubRequests(): void
    {
        $this->handle(HttpKernelInterface::SUB_REQUEST);

        self::assertNull($this->agent->receive());
    }

    public function testUsesTheDefaultAddressWhenNoneIsSet(): void
    {
        putenv('JUDOSCALE_AGENT_ADDR');

        self::assertGreaterThan(0, (int) $this->handle(HttpKernelInterface::MAIN_REQUEST));
        self::assertNull($this->agent->receive());
    }

    private function handle(int $type): string
    {
        $this->kernel->boot();
        $request = Request::create('/');
        $request->headers->set('X-Request-Start', (string) (int) ((microtime(true) - 1) * 1000));

        return $this->kernel->handle($request, $type, false)->getContent();
    }

    private static function currentExceptionHandler(): ?callable
    {
        $handler = set_exception_handler(null);
        restore_exception_handler();

        return $handler;
    }
}
