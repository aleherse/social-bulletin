# ADR-0028: Adopt One Documentation Site For Generated References

- Status: Accepted
- Date: 2026-12-13

## Context

The project generates its references from committed sources:
the HTTP API (OpenAPI, ADR-0023), the realtime notifications (AsyncAPI, ADR-0025),
the architecture (C4 model, ADR-0027), and more to come, such as the database schema.
Each format needs its own renderer, and each rendered reference needs somewhere to be read.
Without one place for them, every reference would choose its own location, build and entry point,
and its ADR would have to decide them again.

## Decision

`apps/docs` SHALL be the one documentation site for generated references,
and this ADR SHALL be the only place that decides how it is laid out and built.
The ADR choosing a document's format and renderer SHALL only name the path it is served at.

- Sources SHALL be committed under `apps/docs/sources/`,
  in one folder per document named after its path: `sources/<name>/` holds every source file of `/<name>/`.
  The rendered site SHALL be built into `apps/docs/dist/`, which is not committed,
  and served by nginx at `DEV_DOCS_URL` (ADR-0000).
- Each document SHALL own one stable top-level path, `/<name>/`,
  and one entry in the `documents` list of `apps/docs/build.mjs`, which renders the landing page at `/`.
  The paths today are `/api/` (OpenAPI, Scalar), `/event/` (AsyncAPI, AsyncAPI React component),
  `/database/` (DBML, `@dbml/core` and Mermaid in the browser), `/architecture/` (C4 model, Structurizr)
  and `/requirements/` (the requirements trace, OpenFastTrace's HTML report as it is).
- `make docs-build` SHALL be the single entry point that renders the whole site;
  `make init` and the gate's build stage (ADR-0015) call it and nothing else.
  It runs `npm run build` in `apps/docs` first, which empties `dist/` and renders the landing page and the Node-rendered documents,
  then each renderer that needs another container as a `docs-<name>-export` target writing into `dist/<name>/`.
- Every source SHALL be validated in `LINT_CHECKS`,
  either by `make docs-lint` (Node tools in `apps/docs/package.json`)
  or by its own `docs-<name>-validate` target.
  A source generated from the code SHALL also have a `<name>-check` target that fails when it is stale.
- Renderers SHALL be copied into `dist/` from installed packages or run from pinned images,
  so the site loads no script or style from a CDN and works offline.
- Adding a document SHALL follow `documentation-site-0001`.

## Consequences

- A new document is one ADR for its format and renderer plus the checklist in `documentation-site-0001`;
  the ADRs choosing each format do not change when the site does.
- The landing page is hand-listed in `build.mjs`, so a document missing from `documents` is unreachable from `/`.
  The rule's checklist covers it; nothing checks it automatically.
- The build order is load-bearing: a `docs-<name>-export` target run before `npm run build` is wiped by it.
- The Markdown in `docs/` (ADRs, rules, engineering guides) and the README are not part of the site
  and are read on GitHub; rendering them would need a static-site generator and its own ADR.
- A static-site generator (Starlight, Docusaurus) was not chosen for the references either:
  each renderer already produces a finished page, and a generator would only wrap them.
- One hostname per document was not chosen: it multiplies nginx configs and certificate names and loses the single entry point.
- Hosting the site outside local development is not decided yet.
