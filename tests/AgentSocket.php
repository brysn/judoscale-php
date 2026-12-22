<?php

namespace Armstrong\Judoscale\Tests;

/**
 * Stands in for the agent by receiving its UDP packets.
 */
final class AgentSocket
{
    public readonly string $address;

    /** @var resource */
    private $socket;

    public function __construct()
    {
        $this->socket = stream_socket_server('udp://127.0.0.1:0', $code, $message, STREAM_SERVER_BIND);
        $this->address = stream_socket_get_name($this->socket, false);
    }

    public function receive(): ?string
    {
        $read = [$this->socket];
        $write = $except = null;

        return stream_select($read, $write, $except, 0, 200_000) ? stream_socket_recvfrom($this->socket, 64) : null;
    }
}
