# Email session

These requirements describe what the code and its tests do today.
Terms are defined in the [glossary](../glossary.md).

## Feature: Email session

`feat~email-session~1`

A visitor signs in with just an email address,
which registers them the first time and signs them in to the same user afterwards.
The session lives in the `token` cookie, slides forward while it is used,
and ends when the user logs out (ADR-0011).

Needs: req

## Signing in

### A new email registers a user

`req~sign-in-registers-new-email~1`

When a visitor signs in with an email that no user has,
the API SHALL register a user with that email.

Covers: feat~email-session~1

Needs: api, impl, utest, atest, etest

### A known email signs in its user

`req~sign-in-reuses-known-email~1`

When a visitor signs in with the email of an existing user,
the API SHALL sign them in as that user without registering another.

Covers: feat~email-session~1

Needs: impl, utest, atest

### Surrounding whitespace is not part of an email

`req~email-stored-without-surrounding-whitespace~1`

The API SHALL store and look up a user's email without its surrounding whitespace.

Covers: feat~email-session~1

Needs: impl, utest

### A blank or malformed email is rejected

`req~sign-in-rejects-invalid-email~1`

If a visitor signs in with a blank or malformed email,
then the API SHALL reject the sign-in with HTTP status 422 without registering a user.

Covers: feat~email-session~1

Needs: impl, utest, atest

### Signing in sets the session cookie

`req~sign-in-sets-session-cookie~1`

When a visitor signs in,
the API SHALL set an httpOnly, same-site strict `token` cookie that expires one hour later.

Comment:
The cookie keeps the token away from the web app's JavaScript (ADR-0011).

Covers: feat~email-session~1

Needs: impl, atest

## Keeping the session

### The signed-in user can read their account

`req~me-answers-signed-in-user~1`

When a user requests their own account,
the API SHALL answer with that user's id and email.

Covers: feat~email-session~1

Needs: api, impl, utest, atest, etest

### A session about to expire is renewed

`req~session-renewed-under-20-minutes~1`

When a user's request carries a `token` cookie with less than 20 minutes left,
the API SHALL answer with a fresh `token` cookie that expires one hour later.

Comment:
An active session therefore slides forward instead of ending an hour after signing in.

Covers: feat~email-session~1

Needs: impl, atest

### A session with time left is kept

`req~session-kept-over-20-minutes~1`

While a `token` cookie has 20 minutes or more left,
the API SHALL NOT replace it.

Covers: feat~email-session~1

Needs: impl, atest

### A request without a valid session is unauthorised

`req~request-without-session-unauthorised~1`

If a request that needs a session carries no `token` cookie, or one that is not a valid, unexpired session token,
then the API SHALL reject it with HTTP status 401.

Comment:
Every `/api` path needs a session except signing in, logging out, `/api/health`, `/api/wake` and the OpenAPI document.
Guests creating a movement, looking up a place or asking for a realtime ticket are cases of this rule.

Covers: feat~email-session~1

Needs: impl, atest

### A token for a removed user is unauthorised

`req~token-for-removed-user-unauthorised~1`

If a request that needs a session carries a `token` cookie for a user who no longer exists,
then the API SHALL reject it with HTTP status 401.

Covers: feat~email-session~1

Needs: impl, atest

## Ending the session

### Logging out clears the session cookie

`req~logout-clears-session-cookie~1`

When a user logs out,
the API SHALL clear the `token` cookie.

Covers: feat~email-session~1

Needs: api, impl, atest, etest

### A token for a removed user does not block signing in or out

`req~stale-token-ignored-by-sign-in-and-logout~1`

If a sign-in or logout request carries a `token` cookie for a user who no longer exists,
then the API SHALL NOT reject it.

Covers: feat~email-session~1

Needs: impl, atest

## Web app

### Without a session the home page asks for an email

`req~home-shows-sign-in-form-without-session~1`

While the visitor has no session,
the web app SHALL show the sign-in form on the home page.

Covers: feat~email-session~1

Needs: impl, utest, etest

### The home page greets the signed-in user

`req~home-greets-signed-in-user~1`

While a user is signed in,
the web app SHALL greet them by their email on the home page.

Covers: feat~email-session~1

Needs: impl, utest, etest

### The form checks the email before sending it

`req~sign-in-form-checks-email~1`

If a visitor submits the sign-in form with an email that is not shaped like an address,
then the web app SHALL NOT send it to the API.

Comment:
The check is a convenience; the API decides whether an email is valid.

Covers: feat~email-session~1

Needs: impl, utest

### The form shows why the API refused a sign-in

`req~sign-in-form-shows-api-error~1`

If the API rejects a sign-in,
then the web app SHALL show the message for the error the API returns.

Comment:
The API's error title is a translation key; the web app shows its text in the page's language.

Covers: feat~email-session~1

Needs: impl, utest

### Signing in returns to the page the visitor wanted

`req~sign-in-returns-to-attempted-page~1`

When a visitor signs in after the web app sent them to sign in,
the web app SHALL open the page they were going to.

Comment:
The page travels in the `next` query parameter of the sign-in page (ADR-0019).

Covers: feat~email-session~1

Needs: impl, etest

### Logging out shows the sign-in form

`req~logout-shows-sign-in-form~1`

When a user logs out,
the web app SHALL show the sign-in form.

Covers: feat~email-session~1

Needs: impl, etest
