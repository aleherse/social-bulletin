# Realtime notifications

These requirements describe what the code and its tests do today.
Terms are defined in the [glossary](../glossary.md).

## Feature: Realtime notifications

`feat~realtime-notifications~1`

A signed-in user's browser subscribes to their own channels on the realtime endpoint
with short-lived tickets the API issues,
and keeps reconnecting when the connection drops (ADR-0025).
What each notification says is specified with the feature that publishes it.

Needs: req

## Tickets

### A user is issued a ticket for their channels

`req~ticket-issued-for-users-channels~1`

When a user asks for a realtime ticket,
the API SHALL answer with a signed ticket naming that user, the realtime endpoint and the user's own channels.

Covers: feat~realtime-notifications~1

Needs: api, impl, itest, atest

### A ticket lasts 60 seconds

`req~ticket-expires-after-60-seconds~1`

The API SHALL make each realtime ticket expire 60 seconds after it is issued.

Covers: feat~realtime-notifications~1

Needs: impl, itest

### A ticket is not a session

`req~ticket-not-accepted-as-session~1`

The API SHALL NOT accept a realtime ticket as a session.

Comment:
The ticket carries no `username` claim, which the API's session authenticator requires,
and has the `realtime` audience.

Covers: feat~realtime-notifications~1

Needs: impl, itest

### Guests are refused a ticket

`req~ticket-rejects-guest~1`

If a request without a session asks for a realtime ticket,
then the API SHALL reject it with HTTP status 401.

Covers: feat~realtime-notifications~1

Needs: impl, atest

## Publishing

### A failed publish keeps the change

`req~failed-publish-keeps-change~1`

If publishing a notification fails,
then the API SHALL complete the request that made the change.

Comment:
The change is stored before its notification is published, and no transaction spans both (ADR-0025),
so failing the request would report a stored change as undone.

Covers: feat~realtime-notifications~1

Needs: impl, itest

### A failed publish is logged

`req~failed-publish-logged~1`

If publishing a notification fails,
then the API SHALL log an error naming the channel and the reason the publish failed.

Covers: feat~realtime-notifications~1

Needs: impl, itest

## Web app

### Open movement pages subscribe to the user's channels

`req~web-subscribes-to-ticket-channels~1`

While a movements page is open,
the web app SHALL subscribe to every channel of the user's realtime ticket.

Covers: feat~realtime-notifications~1

Needs: impl, utest, etest

### A lost connection is retried with backoff

`req~web-reconnects-with-backoff~1`

If the realtime connection closes or no ticket can be issued,
then the web app SHALL try again after a wait that starts at 1 second and doubles up to 30 seconds.

Covers: feat~realtime-notifications~1

Needs: impl, utest
