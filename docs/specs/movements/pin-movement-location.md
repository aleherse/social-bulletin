# Pin a movement's location on a map

These requirements describe what the code and its tests do today.
Terms are defined in the [glossary](../glossary.md).

## Feature: Pin a movement's location on a map

`feat~pin-movement-location~1`

While drafting a movement with a local area, the author pins a point on a map,
or their current position, and the location field fills with the name of the place there
at the movement's area level.
The point stays in the browser: only the name the author keeps is saved.

Needs: req

## The map

### A local area offers a map

`req~form-shows-map-for-local-area~1`

While the movement form's area is not `international`,
the web app SHALL show a map in the form.

Covers: feat~pin-movement-location~1

Needs: impl, utest, etest

### An international movement has no map

`req~form-hides-map-for-international~1`

While the movement form's area is `international`,
the web app SHALL NOT show a map.

Comment:
Choosing `international` also drops a pinned point and abandons its pending lookup.

Covers: feat~pin-movement-location~1

Needs: impl, utest

### A click pins the point

`req~map-click-places-marker~1`

When an author clicks a point on the map,
the web app SHALL place the one marker at that point.

Covers: feat~pin-movement-location~1

Needs: impl, utest, etest

### The map uses OpenStreetMap's tiles and credits them

`req~map-uses-openstreetmap-tiles-with-credit~1`

The web app SHALL draw the map from the tiles of `tile.openstreetmap.org` with the OpenStreetMap credit.

Comment:
OpenStreetMap's tile usage policy requires the credit; the tile servers see the map view, never the pinned point.

Covers: feat~pin-movement-location~1

Needs: impl, utest

## The author's position

### "Use my location" pins the author's position

`req~my-location-places-marker~1`

When an author chooses "use my location" and the browser gives their position,
the web app SHALL place the marker at that position.

Covers: feat~pin-movement-location~1

Needs: impl, utest, etest

### The position is asked for only on request

`req~position-asked-only-on-request~1`

The web app SHALL NOT ask the browser for the author's position until the author chooses "use my location".

Covers: feat~pin-movement-location~1

Needs: impl, utest

### A missing position is explained

`req~position-failure-explained~1`

If the browser refuses or cannot give the author's position,
then the web app SHALL tell the author without changing the location field.

Covers: feat~pin-movement-location~1

Needs: impl, utest

## Naming the point

### The marker fills the location name

`req~marker-fills-location-name~1`

When an author places or moves the marker,
the web app SHALL fill the location field with the name the API finds at the form's area.

Covers: feat~pin-movement-location~1

Needs: impl, utest, etest

### Changing the area keeps the location name

`req~area-change-keeps-location-name~1`

When an author changes the movement form's area,
the web app SHALL NOT change the location field.

Comment:
The point is not looked up again either: a name follows a pin, never an area change.

Covers: feat~pin-movement-location~1

Needs: impl, utest

### Typing keeps the marker

`req~typed-name-keeps-marker~1`

When an author types in the location field,
the web app SHALL leave the marker where it is.

Covers: feat~pin-movement-location~1

Needs: impl, utest

### A saved draft opens without a marker

`req~saved-draft-opens-without-marker~1`

When an author opens a saved draft for editing,
the web app SHALL show its saved location name with no marker on the map.

Covers: feat~pin-movement-location~1

Needs: impl, utest

### A point without a place is explained

`req~no-place-explained~1`

If the API finds no place at the form's area for a pinned point,
then the web app SHALL tell the author while keeping the marker.

Covers: feat~pin-movement-location~1

Needs: impl, utest

### A failed lookup is explained apart

`req~lookup-failure-explained~1`

If the place lookup fails or gives no answer within 10 seconds,
then the web app SHALL tell the author with a message other than the one for a point without a place.

Covers: feat~pin-movement-location~1

Needs: impl, utest

## Looking up a place

### The smallest place at the area's rank names the point

`req~lookup-names-smallest-place-at-rank~1`

When a user looks up a point at an area,
the API SHALL answer with the name of the smallest place at that area's rank that contains the point.

Comment:
The ranks, largest first: the country for `national`, the first-level division for `state`,
the second-level division for `province`, the grouping of municipalities for `region`,
the municipality for `municipality`, the neighbourhood for `neighborhood`.

Covers: feat~pin-movement-location~1

Needs: api, impl, utest, atest

### A point without a place has no name

`req~lookup-answers-no-name~1`

If no place at the area's rank contains a looked-up point,
then the API SHALL answer with no name.

Covers: feat~pin-movement-location~1

Needs: impl, atest

### A nearby neighbourhood point names the point

`req~neighbourhood-falls-back-to-nearest-point~1`

If no neighbourhood area contains a point looked up at `neighborhood`,
then the API SHALL answer with the name of the nearest neighbourhood point within 1000 metres.

Comment:
Many cities mark neighbourhoods as points rather than areas.

Covers: feat~pin-movement-location~1

Needs: impl, utest, atest

### Names are local

`req~lookup-answers-local-name~1`

The API SHALL answer a lookup with the place's local official name, whatever language the request asks for.

Covers: feat~pin-movement-location~1

Needs: impl, atest

### Spanish land is named at the top two ranks

`req~spanish-land-named-at-national-and-state~1`

When a user looks up a point on Spanish land at `national` or `state`,
the API SHALL answer with a name.

Comment:
Spanish land is the mainland, the Balearic and Canary Islands, Ceuta and Melilla.

Covers: feat~pin-movement-location~1

Needs: impl, atest

### A lookup needs an area with a rank

`req~lookup-rejects-area-without-rank~1`

If a lookup has no area, or an area other than `national`, `state`, `province`, `region`, `municipality` or `neighborhood`,
then the API SHALL reject it with HTTP status 422.

Comment:
`international` has no single place to name, so it has no rank.
The error document points at `/area`.

Covers: feat~pin-movement-location~1

Needs: impl, utest, atest

### Guests cannot look up places

`req~lookup-rejects-guest~1`

If a request without a session looks up a place,
then the API SHALL reject it with HTTP status 401.

Comment:
Every `/api` path requires a session (`apps/api/config/packages/security.yaml`).

Covers: feat~pin-movement-location~1

Needs: impl, atest

## Keeping the point private

### The point travels only in a lookup's body

`req~point-sent-only-in-lookup-body~1`

When the web app looks up a point,
the web app SHALL send the point only in the body of a request to the API's place lookup.

Comment:
No third-party geocoder receives it, and no URL carries it into a request log.

Covers: feat~pin-movement-location~1

Needs: impl, utest

### Saving sends the name without the point

`req~form-saves-name-without-point~1`

When an author saves the movement form,
the web app SHALL send the location name without the pinned point.

Covers: feat~pin-movement-location~1

Needs: impl, utest

### An out-of-range point is rejected without echoing it

`req~lookup-rejects-out-of-range-point~2`

If a lookup's latitude or longitude is out of range,
then the API SHALL reject it with HTTP status 422 without repeating the value.

Covers: feat~pin-movement-location~1

Needs: impl, utest, atest

## Not promoted

- **FR-012, the map data build** (`docker/map/check-places.sh` completing clipped boundaries from Overpass
  and failing when they are still missing): the build script has no test.
