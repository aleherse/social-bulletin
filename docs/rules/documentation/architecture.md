# Documentation / Architecture

## documentation-architecture-0001: Structural changes update the C4 model

**WHEN** a change adds, removes or renames an app, container, queue, database, data store or external system,
or changes how two of them talk (protocol or direction)

**THEN** update `apps/docs/sources/architecture/c4_model.dsl` in the same change —
each element with a description and a technology, each relationship with its protocol —
and run `make docs-c4-validate` (ADR-0027)

**Example:**

| Change                                   | Model update                                                                                                   |
|------------------------------------------|----------------------------------------------------------------------------------------------------------------|
| Add `docker/realtime` and AppSync Events | `realtime = container "Realtime channel" … "AWS AppSync Events"`, `api.realtimePublisher -> realtime "Publishes notifications to" "HTTPS, IAM-signed"` |
| `docker/map` starts querying Overpass    | `overpass = softwareSystem "Overpass API" … "External"`, `mapBuilder -> overpass "Queries outlying boundaries from" "HTTPS, Overpass QL"` |
