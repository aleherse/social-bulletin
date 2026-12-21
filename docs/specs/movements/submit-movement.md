# Submit a movement as a proposal

These requirements describe what the code and its tests do today.
Terms are defined in the [glossary](../glossary.md).

## Feature: Submit a movement as a proposal

`feat~submit-movement~1`

An author submits one of their draft movements,
which turns it into a proposal they can no longer edit.
The API refuses drafts that are not ready
and movements that are not the author's to submit,
and tells the author's open browser windows that the movement changed.

Needs: req

## Submitting a draft

### A described draft becomes proposed

`req~submit-proposes-described-draft~1`

When an author submits a draft whose description is not empty,
the API SHALL change the movement's status to `proposed`.

Covers: feat~submit-movement~1

Needs: api, impl, utest, itest, atest, etest

### A draft without a description is rejected

`req~submit-rejects-empty-description~1`

If an author submits a draft whose description is empty,
then the API SHALL reject the submission with HTTP status 400.

Comment:
The error document points at `/description`.
The constitution's test pyramid proves this rejection once in PHPSpec
and once at the HTTP contract,
so it needs no PHPUnit integration test or Playwright journey.

Covers: feat~submit-movement~1

Needs: api, impl, utest, atest

### Only a draft can be submitted

`req~submit-rejects-non-draft~1`

If an author submits a movement whose status is not `draft`,
then the API SHALL reject the submission with HTTP status 409.

Covers: feat~submit-movement~1

Needs: api, impl, utest, atest

### Another user's movement cannot be submitted

`req~submit-hides-other-users-movement~1`

If a user submits a movement that another user authored,
then the API SHALL reject the submission with HTTP status 404.

Rationale:
Answering 404 rather than 403 does not reveal that the movement exists.
The repository's author filter is the lowest layer that proves this,
which is why the requirement needs a PHPUnit integration test.

Covers: feat~submit-movement~1

Needs: api, impl, utest, itest, atest

## Telling the author

### Submission is pushed to the author's channel

`req~submit-notifies-author~1`

When a movement is submitted,
the API SHALL publish a `MovementChanged` notification with the change `submitted` on its author's movements channel.

Comment:
The movement is stored as `proposed` before the notification is published, and no transaction spans both.
If publishing fails, the submission still succeeds, as the realtime notifications feature requires.

Covers: feat~submit-movement~1

Needs: api, impl, utest, itest

## Web app

### Only a draft offers the submit button

`req~submit-button-only-for-drafts~1`

While a movement's status is not `draft`,
the web app SHALL NOT show the Submit proposal button on the movement's page.

Covers: feat~submit-movement~1

Needs: impl, utest, etest
