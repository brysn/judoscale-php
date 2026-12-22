<?php

namespace Armstrong\Judoscale;

/**
 * Sends queue times to the Judoscale agent running beside the app.
 */
class AgentClient
{
    public const DEFAULT_ADDRESS = '127.0.0.1:8127';

    public function __construct(private readonly string $address = self::DEFAULT_ADDRESS)
    {
    }

    /**
     * UDP never waits for a reply, so a stopped agent can't slow down or fail a request.
     */
    public function send(int $queueTimeMs): void
    {
        $socket = @stream_socket_client('udp://' . $this->address);
        if ($socket) {
            @fwrite($socket, (string) $queueTimeMs);
            fclose($socket);
        }
    }
}
