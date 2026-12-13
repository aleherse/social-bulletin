# ADR-0030: Run Everything In UTC

- Status: Accepted
- Date: 2026-12-13

## Context

The application stores points in time, and they pass through PHP, PostgreSQL, the browser and logs,
locally in containers and in AWS on Lambda and Aurora.
A stored time only means one instant if every writer and reader agrees on its zone.
Most of these layers default to UTC,
but a default can change with a base image, a host setting or a console edit, and nobody would notice.
The schema reference (ADR-0029) also writes each column type as the database holds it,
so one storage convention for timestamps keeps it exact.

## Decision

Every layer SHALL run in UTC, set explicitly rather than inherited.

- PHP SHALL read `date.timezone = UTC` from `apps/api/php/conf.d/timezone.ini`.
  Bref scans `php/conf.d` inside the Lambda package,
  and `docker-compose.yml` appends the same directory to `PHP_INI_SCAN_DIR`, so one file serves both.
- Every Compose service SHALL set `TZ: UTC`,
  and the `postgres` service SHALL start with `-c timezone=UTC -c log_timezone=UTC`.
- The shared Aurora cluster SHALL use a cluster parameter group with `timezone = UTC` (`infrastructure/platform`).
- Lambda needs no setting: AWS reserves `TZ` and runs every function in UTC.
- Playwright SHALL run the browser with `timezoneId: 'UTC'`.
- Timestamps SHALL be stored as `TIMESTAMP` holding UTC, commented `UTC`.
  The queries write `now()` and PHP reads the value back with its default zone; both are UTC because of the settings above.

## Consequences

- A clock reads the same in logs, the database, the API and the browser journeys, wherever they run.
- Times reach clients as ISO 8601 with `+00:00`; showing them in a user's own zone is the frontend's job.
- A `TIMESTAMP` column carries no zone of its own, so its `UTC` comment is what says how to read it.
- The stored values are only correct while the settings hold: a database session or PHP runtime in another zone
  would store and read local times without an error. No test checks the settings.
