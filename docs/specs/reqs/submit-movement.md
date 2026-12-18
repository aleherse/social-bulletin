# Requirements: Submit a movement as a proposal

The key words "MUST", "MUST NOT", "REQUIRED", "SHALL", "SHALL NOT",
"SHOULD", "SHOULD NOT", "RECOMMENDED", "NOT RECOMMENDED", "MAY", and "OPTIONAL"
in this document are to be interpreted as described in BCP 14 [RFC2119] [RFC8174]
when, and only when, they appear in all capitals, as shown here.

These requirements describe what the code and its tests do today.
Terms are defined in the [glossary](../glossary.md).

## Submitting a draft

### A described draft becomes proposed

`req~submit-proposes-described-draft~1`

When an author submits a draft whose description is not empty,
the API MUST change the movement's status to `proposed`.

Covers: feat~submit-movement~1

Needs: api, impl, utest, itest, atest, etest

### A draft without a description is rejected

`req~submit-rejects-empty-description~1`

If an author submits a draft whose description is empty,
then the API MUST reject the submission with HTTP status 400.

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
then the API MUST reject the submission with HTTP status 409.

Covers: feat~submit-movement~1

Needs: api, impl, utest, atest

### Another user's movement is not found

`req~submit-hides-other-users-movement~1`

If a user submits a movement that another user authored,
then the API MUST reject the submission with HTTP status 404.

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
the API MUST publish a `MovementChanged` notification with the change `submitted` on its author's movements channel.

Comment:
[TBD: The movement is stored as `proposed` before the notification is published, and no transaction spans both.
If publishing fails, the request fails while the movement stays `proposed`.
Should a failed publish undo the submission, be retried, or be logged and ignored?]

Covers: feat~submit-movement~1

Needs: api, impl, utest, itest

## Web app

### Only a draft offers the submit button

`req~submit-button-only-for-drafts~1`

While a movement's status is not `draft`,
the web app MUST NOT show the Submit proposal button on the movement's page.

Covers: feat~submit-movement~1

Needs: impl, utest, etest

## Open questions

- `req~submit-notifies-author~1`: what a failed publish should do to the submission (see its `[TBD]`).
