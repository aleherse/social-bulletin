# JSON:API documents

These requirements describe what the code and its tests do today.
Terms are defined in the [glossary](../glossary.md).

## Feature: JSON:API documents

`feat~json-api~1`

The API speaks JSON:API: it answers with resource and error documents
of media type `application/vnd.api+json`,
and refuses request bodies that are not a resource object of the type the endpoint takes.

Needs: req

## Responses

### Resources are sent as JSON:API documents

`req~responses-are-json-api-documents~1`

When the API answers a request with a resource,
the API SHALL send it as a JSON:API document with media type `application/vnd.api+json`.

Covers: feat~json-api~1

Needs: impl, atest

### Errors are sent as JSON:API error documents

`req~errors-are-json-api-documents~1`

When the API rejects a request,
the API SHALL answer with a JSON:API error document with media type `application/vnd.api+json`.

Comment:
An error about a field carries a source pointer to it, such as `/title`.

Covers: feat~json-api~1

Needs: impl, atest

## Request bodies

### Another media type is unsupported

`req~request-rejects-other-media-type~1`

If a request body is sent with a media type other than `application/vnd.api+json`,
then the API SHALL reject it with HTTP status 415.

Covers: feat~json-api~1

Needs: impl, atest

### A body that is not JSON is rejected

`req~request-rejects-malformed-json~1`

If a request body is not valid JSON,
then the API SHALL reject it with HTTP status 400.

Covers: feat~json-api~1

Needs: impl, atest

### A body that is not a resource object is rejected

`req~request-rejects-non-resource-document~1`

If a request body's `data` is not an object with a string `type` and, when present, object `attributes`,
then the API SHALL reject it with HTTP status 400.

Covers: feat~json-api~1

Needs: impl, atest

### A resource that does not match the endpoint is a conflict

`req~request-rejects-resource-mismatch~1`

If a request's resource type is not the one the endpoint takes, or its id is not the one in the path,
then the API SHALL reject it with HTTP status 409.

Covers: feat~json-api~1

Needs: impl, atest

## Web app

### The web app sends resource objects

`req~web-sends-json-api-resource-objects~1`

When the web app sends attributes to the API,
the web app SHALL send them as a JSON:API resource object with media type `application/vnd.api+json`.

Covers: feat~json-api~1

Needs: impl, utest
