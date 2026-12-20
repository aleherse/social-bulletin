# Glossary

Terms the requirements under `docs/specs/` may use.
A requirement's subject (the noun after "the" in its main clause)
names a system from the **Systems** table.
`scripts/req-lint` checks the subject against the first column of that table only.

## Systems

| Term    | Definition                                                                                          |
|---------|-----------------------------------------------------------------------------------------------------|
| API     | The Symfony HTTP application in `apps/api` together with the `packages/core` logic it runs.          |
| web app | The React single-page application in `apps/web` that a user's browser runs.                          |

## Actors

| Term    | Definition                                                     |
|---------|----------------------------------------------------------------|
| user    | A person signed in to the API with the `token` session cookie. |
| author  | The user who created a given movement.                         |
| visitor | A person using the web app or the API without a session.       |

## Domain terms

Grouped by the area of `docs/specs` whose requirements use them.

### API

| Term   | Definition                                                                                                   |
|--------|--------------------------------------------------------------------------------------------------------------|
| reject | Answer a request with a JSON:API error document and the given HTTP status, leaving the stored data unchanged. |

### Movements

| Term                           | Definition                                                                                                       |
|--------------------------------|------------------------------------------------------------------------------------------------------------------|
| movement                       | A cause an author proposes to organise around, with a title, description, category, area and location.             |
| description                    | The Markdown body of a movement; empty when it holds only whitespace.                                             |
| status                         | The lifecycle state of a movement: `draft` or `proposed`.                                                         |
| draft                          | The status a movement is created in; only a draft can be edited or submitted.                                     |
| proposed                       | The status a movement reaches once it has been submitted.                                                         |
| submit                         | `POST /api/movements/{id}/submit`: the author's request to move a draft to `proposed`.                             |
| Submit proposal button         | The button the web app shows on a movement's page to submit it.                                                   |
| movements channel              | The realtime channel `/users/{userId}/movements` that only the user `userId` can subscribe to (ADR-0025).         |
| `MovementChanged` notification | The realtime message, described in the AsyncAPI document, that tells a user which of their movements changed and how. |

### Realtime

| Term              | Definition                                                                                                                              |
|-------------------|-----------------------------------------------------------------------------------------------------------------------------------------|
| realtime endpoint | The AppSync Events WebSocket endpoint the web app subscribes to for notifications (ADR-0025).                                            |
| realtime ticket   | `POST /api/realtime-tickets`: a short-lived signed token that lets a browser subscribe to its user's channels on the realtime endpoint.  |

### Session

| Term           | Definition                                                                      |
|----------------|---------------------------------------------------------------------------------|
| session        | The signed-in state the API recognises from a valid, unexpired `token` cookie.   |
| `token` cookie | The cookie holding the session's signed JWT (ADR-0011).                          |
| sign in        | `POST /api/session`: a visitor's request to register or sign in with an email.   |
| log out        | `POST /api/logout`: a user's request to end their session.                       |
