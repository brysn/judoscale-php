# Changelog

## 0.1.1 - 2026-12-22

- The agent runs wherever it is started, instead of exiting on Heroku dynos other than `web`. Start it on
  `web` dynos only, as shown in the README.

## 0.1.0 - 2026-12-21

- Agent that reports request queue times to Judoscale about every 10 seconds.
- `QueueTimeReporter` for any PHP app.
- Symfony bundle for 5.4, 6.4 and 7.4.
