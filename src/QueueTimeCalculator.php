<?php

namespace Armstrong\Judoscale;

/**
 * Works out how long a request waited before PHP picked it up.
 */
class QueueTimeCalculator
{
    /** 2000-01-01 in seconds. Anything larger than this, scaled up, must be in a smaller unit. */
    private const CUTOFF = 946_684_800;

    /**
     * @param string|null $requestStart the X-Request-Start header
     * @param float|null  $now          the current time in seconds, or null to use the clock
     *
     * @return int|null milliseconds, or null if the header is missing or unreadable
     */
    public function calculate(?string $requestStart, ?float $now = null): ?int
    {
        // Hosts send whole milliseconds (Heroku), microseconds or nanoseconds (Render), or
        // fractional seconds (NGINX), sometimes with a "t=" prefix.
        if (!preg_match('/^\s*(?:t=)?(\d+(?:\.\d+)?)\s*$/', $requestStart ?? '', $matches)) {
            return null;
        }

        $value = (float) $matches[1];
        $startedAt = match (true) {
            $value > self::CUTOFF * 1e9 => $value / 1e9,
            $value > self::CUTOFF * 1e6 => $value / 1e6,
            $value > self::CUTOFF * 1e3 => $value / 1e3,
            $value > self::CUTOFF       => $value,
            default                     => null,
        };
        if (null === $startedAt) {
            return null;
        }

        // The host's clock can be slightly ahead of ours.
        return max(0, (int) round((($now ?? microtime(true)) - $startedAt) * 1000));
    }
}
