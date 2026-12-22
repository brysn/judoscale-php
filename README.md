# judoscale-php

Reports request queue times from PHP apps to [Judoscale](https://judoscale.com), so it can autoscale web
servers. This is an unofficial package.

PHP-FPM keeps nothing running between requests, so a small agent runs beside the app:

1. The host stamps each request with an `X-Request-Start` header.
2. PHP works out how long the request waited and sends that to the agent over local UDP, without waiting
   for a reply.
3. The agent reports to Judoscale about every 10 seconds.

## Requirements

- PHP 8.3 or later
- Linux on x86-64
- A host or proxy that sets `X-Request-Start`. Heroku does. Behind an AWS load balancer, add an
  [NGINX sidecar](https://judoscale.com/docs/nginx-sidecar).

## Install

Add the repository to the app's `composer.json`:

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/brysn/judoscale-php"}
]
```

Then:

```
composer require armstrong/judoscale-php
```

### Start the agent

Run `vendor/bin/judoscale-agent` beside the web server. On Heroku, add `.profile.d/judoscale.sh` to the app:

```bash
# Restarts the agent if it crashes, but gives up after 3 crashes in a row within 10 seconds of starting.
(
    crashes=0
    while [ "$crashes" -lt 3 ]; do
        started=$SECONDS
        vendor/bin/judoscale-agent && exit
        if [ $((SECONDS - started)) -lt 10 ]; then crashes=$((crashes + 1)); else crashes=0; fi
        echo "[judoscale-agent] crashed"
        sleep 5
    done
    echo "[judoscale-agent] crashed 3 times in a row, not restarting"
) &
```

Crashes and failed reports are logged with the prefix `[judoscale-agent]`. The app keeps working while the
agent is off.

On Heroku the agent exits straight away on dynos other than `web`. It does the same anywhere
`JUDOSCALE_URL` isn't set.

### Symfony

Enable the bundle in `config/bundles.php`:

```php
Armstrong\Judoscale\Symfony\JudoscaleBundle::class => ['prod' => true],
```

Every request is then reported. The queue time in milliseconds is also available to the app:

```php
$request->attributes->get(Armstrong\Judoscale\Symfony\QueueTimeListener::ATTRIBUTE);
```

### Any other app

Call this as early as possible in each request:

```php
use Armstrong\Judoscale\{AgentClient, QueueTimeCalculator, QueueTimeReporter};

$reporter = new QueueTimeReporter(new QueueTimeCalculator(), new AgentClient());
$queueTimeMs = $reporter->report($_SERVER['HTTP_X_REQUEST_START'] ?? null);
```

## Environment variables

| Variable | Purpose |
|---|---|
| `JUDOSCALE_URL` | Where to report. The Judoscale Heroku add-on sets it. |
| `JUDOSCALE_CONTAINER` | Name for this instance. Detected on Heroku, Amazon ECS, Render, Fly.io, Railway, Hatchbox and Scalingo, and otherwise the hostname. |
| `JUDOSCALE_AGENT_ADDR` | Address the agent listens on. Defaults to `127.0.0.1:8127`. The Symfony bundle sends there too; in other apps, pass the same address to `AgentClient`. |

## Develop

Both scripts need only Docker.

- `./test.sh` runs the PHP tests on each supported Symfony version.
- `./build.sh` runs the agent's tests and rebuilds `bin/judoscale-agent`. Commit the rebuilt binary.

## License

[MIT](LICENSE)
