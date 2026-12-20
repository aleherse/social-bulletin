# Propose a movement

These requirements describe what the code and its tests do today.
Terms are defined in the [glossary](../glossary.md).

## Feature: Propose a movement

`feat~propose-movement~1`

A signed-in user drafts a movement with a title, a category, an area and, for a local area, a location,
and keeps editing it while it is a draft.
Only its author sees or changes it,
and the API refuses drafts whose fields are missing, unknown or too long.

Needs: req

## Creating a draft

### A new movement is stored as its author's draft

`req~create-stores-draft~1`

When a user creates a movement with a title, a category, an area and, unless the area is `international`, a location,
the API SHALL store it as a draft authored by that user.

Covers: feat~propose-movement~1

Needs: api, impl, utest, itest, atest, etest

### A draft may have an empty description

`req~draft-allows-empty-description~1`

While a movement is a draft,
the API SHALL accept an empty description.

Covers: feat~propose-movement~1

Needs: impl, utest, atest

### Guests cannot create movements

`req~create-rejects-guest~1`

If a request without a session creates a movement,
then the API SHALL reject it with HTTP status 401.

Comment:
Every `/api` path requires a session (`apps/api/config/packages/security.yaml`).

Covers: feat~propose-movement~1

Needs: impl, atest

### Guests are sent to sign in

`req~guest-sent-to-sign-in~1`

If a visitor without a session opens a movements page,
then the web app SHALL send them to the sign-in page.

Covers: feat~propose-movement~1

Needs: impl, utest, etest

## Fields

### Categories come from a managed list

`req~categories-listed-in-display-order~1`

The API SHALL list the managed categories in their display order.

Covers: feat~propose-movement~1

Needs: api, impl, utest, atest

### A category outside the managed list is rejected

`req~save-rejects-unknown-category~1`

If a user saves a movement whose category is not in the managed list,
then the API SHALL reject it with HTTP status 400.

Comment:
The database's foreign key decides, so a PHPUnit integration test is the lowest layer that proves it.

Covers: feat~propose-movement~1

Needs: impl, itest

### An area outside the seven levels is rejected

`req~save-rejects-unknown-area~1`

If a user saves a movement whose area is not
`international`, `national`, `state`, `province`, `region`, `municipality` or `neighborhood`,
then the API SHALL reject it with HTTP status 400.

Covers: feat~propose-movement~1

Needs: impl, utest, atest

### A local area needs a location

`req~local-area-requires-location~1`

If a user saves a movement whose area is not `international` without a location,
then the API SHALL reject it with HTTP status 400.

Covers: feat~propose-movement~1

Needs: impl, utest, atest

### An international movement has no location

`req~international-rejects-location~1`

If a user creates a movement whose area is `international` with a location,
then the API SHALL reject it with HTTP status 400.

Covers: feat~propose-movement~1

Needs: impl, utest

### Editing to international clears the location

`req~edit-to-international-clears-location~1`

When an author edits a draft's area to `international`,
the API SHALL clear its location.

Covers: feat~propose-movement~1

Needs: impl, utest, atest

### The form hides the location for international movements

`req~form-hides-location-for-international~1`

While the movement form's area is `international`,
the web app SHALL NOT show the location field.

Covers: feat~propose-movement~1

Needs: impl, utest, etest

### Missing fields are reported per field

`req~save-rejects-missing-fields~1`

If a user saves a movement without a title, a category or an area,
then the API SHALL reject it with HTTP status 400, with an error pointing at each missing field.

Comment:
Creating and editing apply the same rules.

Covers: feat~propose-movement~1

Needs: impl, utest, atest

### The form checks the mandatory fields before sending

`req~form-requires-fields~1`

If an author saves the movement form with an empty title, category, area or local-area location,
then the web app SHALL NOT send the movement to the API.

Covers: feat~propose-movement~1

Needs: impl, utest

### A title is limited to 200 characters

`req~title-limited-to-200-characters~1`

If a user saves a movement whose title is longer than 200 characters,
then the API SHALL reject it with HTTP status 400.

Covers: feat~propose-movement~1

Needs: impl, utest

### A description is limited to 20,000 characters

`req~description-limited-to-20000-characters~1`

If a user saves a movement whose description is longer than 20,000 characters,
then the API SHALL reject it with HTTP status 400.

Covers: feat~propose-movement~1

Needs: impl, utest

### A description renders without raw HTML

`req~description-renders-without-html~1`

When the web app shows a movement's description,
the web app SHALL NOT render raw HTML from its Markdown.

Comment:
Raw HTML is how a description could run a script or embed markup;
`react-markdown` builds elements from the Markdown syntax tree and leaves raw HTML out.

Covers: feat~propose-movement~1

Needs: impl, utest

### Each movement records its author and times

`req~movement-records-author-and-times~1`

The API SHALL store each movement's author, creation time and last update time.

Covers: feat~propose-movement~1

Needs: impl, itest

## Reading and editing

### Users see only their own movements

`req~list-shows-only-own-movements~1`

The API SHALL list only the movements the requesting user authored.

Covers: feat~propose-movement~1

Needs: api, impl, utest, atest

### Movements are listed newest first

`req~list-newest-first~1`

The API SHALL list a user's movements newest first.

Comment:
Movements created at the same instant are ordered by id, newest first.

Covers: feat~propose-movement~1

Needs: impl, atest

### An author can read their own movement

`req~show-returns-own-movement~1`

When an author requests a movement they authored,
the API SHALL answer with that movement.

Covers: feat~propose-movement~1

Needs: api, impl, utest, atest, etest

### Another user's movement is not found

`req~show-hides-other-users-movement~1`

If a user requests a movement that another user authored,
then the API SHALL reject the request with HTTP status 404.

Rationale:
Answering 404 rather than 403 does not reveal that the movement exists.

Covers: feat~propose-movement~1

Needs: api, impl, utest, atest

### Editing a draft keeps it a draft

`req~edit-updates-draft~1`

When an author edits a draft,
the API SHALL store the new fields without changing its status.

Covers: feat~propose-movement~1

Needs: api, impl, utest, itest, atest, etest

### Only a draft can be edited

`req~edit-rejects-non-draft~1`

If an author edits a movement whose status is not `draft`,
then the API SHALL reject the edit with HTTP status 409.

Covers: feat~propose-movement~1

Needs: impl, utest, atest

### Another user's movement cannot be edited

`req~edit-hides-other-users-movement~1`

If a user edits a movement that another user authored,
then the API SHALL reject the edit with HTTP status 404.

Covers: feat~propose-movement~1

Needs: impl, utest, itest, atest

### Only a draft offers the edit form

`req~edit-form-only-for-drafts~1`

While a movement's status is not `draft`,
the web app SHALL NOT show its edit form.

Covers: feat~propose-movement~1

Needs: impl, utest

## Telling the author

### Creation is pushed to the author's channel

`req~create-notifies-author~1`

When a movement is created,
the API SHALL publish a `MovementChanged` notification with the change `created` on its author's movements channel.

Comment:
As with submission, the movement is stored before the notification is published,
and a failed publish is logged without undoing the creation, as the realtime notifications feature requires.

Covers: feat~propose-movement~1

Needs: api, impl, utest, itest

### An edit is pushed to the author's channel

`req~edit-notifies-author~1`

When a draft is edited,
the API SHALL publish a `MovementChanged` notification with the change `updated` on its author's movements channel.

Covers: feat~propose-movement~1

Needs: api, impl, utest, itest

### A notification refreshes the author's movements

`req~movement-change-refetches-movements~1`

When a `MovementChanged` notification arrives,
the web app SHALL refetch the user's movements.

Comment:
The web app also refetches after reconnecting to the realtime endpoint,
since notifications sent while it was disconnected are lost.

Covers: feat~propose-movement~1

Needs: impl, utest, etest
