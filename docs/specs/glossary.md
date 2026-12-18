# Glossary

Terms the requirements under `docs/specs/` may use.
A requirement's subject (the noun after "the" in its main clause)
names a system from the **Systems** table.
`scripts/req-lint` checks the subject against the first column of every table below,
so it cannot tell a system from an actor or a domain term.

## Systems

| Term    | Definition                                                                                          |
|---------|-----------------------------------------------------------------------------------------------------|
| API     | The Symfony HTTP application in `apps/api` together with the `packages/core` logic it runs.          |
| web app | The React single-page application in `apps/web` that a user's browser runs.                          |

## Actors

| Term   | Definition                                                                        |
|--------|-----------------------------------------------------------------------------------|
| user   | A person signed in to the API with the `token` session cookie.                     |
| author | The user who created a given movement.                                            |

## Domain terms

| Term                       | Definition                                                                                                                 |
|----------------------------|----------------------------------------------------------------------------------------------------------------------------|
| movement                   | A cause an author proposes to organise around, with a title, description, category, area and location.                       |
| description                | The Markdown body of a movement; empty when it holds only whitespace.                                                       |
| status                     | The lifecycle state of a movement: `draft` or `proposed`.                                                                   |
| draft                      | The status a movement is created in; only a draft can be edited or submitted.                                               |
| proposed                   | The status a movement reaches once it has been submitted.                                                                   |
| submit                     | `POST /api/movements/{id}/submit`: the author's request to move a draft to `proposed`.                                       |
| reject                     | Answer a request with a JSON:API error document and the given HTTP status, leaving every movement unchanged.                 |
| movements channel          | The realtime channel `/users/{userId}/movements` that only the user `userId` can subscribe to (ADR-0025).                   |
| `MovementChanged` notification | The realtime message, described in the AsyncAPI document, that tells a user which of their movements changed and how. |
| Submit proposal button     | The button the web app shows on a movement's page to submit it.                                                             |
