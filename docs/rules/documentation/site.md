# Documentation / Site

## documentation-site-0001: A new document joins the documentation site in one change

**WHEN** a change adds a rendered reference to the documentation site (`apps/docs`),
such as a new specification, model or schema

**THEN** in the same change (ADR-0028):

1. commit its source files under `apps/docs/sources/<name>/`, a folder of their own named after the path;
2. render it to `apps/docs/dist/<name>/` — in `apps/docs/build.mjs` when a Node package renders it,
   otherwise as a `docs-<name>-export` target that `make docs-build` runs after `npm run build`;
3. add it to the `documents` list in `build.mjs`, so the landing page links `/<name>/`;
4. validate the source in `LINT_CHECKS`, through `npm run lint` in `apps/docs` or a `docs-<name>-validate` target,
   and add a `<name>-check` target when the source is generated from the code;
5. bundle or pin the renderer, never load it from a CDN;
6. update the `make docs-build` help text, its row in `docs/engineering/scaffolding/make.md`, and the README's docs paragraph;
7. let the ADR choosing the format name only its path, not repeat how the site is built.

**Example:**

| Step       | C4 model (ADR-0027)                                                                     |
|------------|-----------------------------------------------------------------------------------------|
| Source     | `apps/docs/sources/architecture/c4_model.dsl`, with the files it `!include`s beside it   |
| Render     | `docs-c4-export`: `structurizr export -format static -output /app/apps/docs/dist/architecture`, run by `docs-build` after `npm run build` |
| Landing    | `{ href: './architecture/', name: 'Architecture', title: 'C4 model', … }` in `documents` |
| Validate   | `docs-c4-validate` in `LINT_CHECKS`                                                     |
| Renderer   | `structurizr/structurizr:2026.10.26-noble`, run as a Compose service                    |
| In the ADR | "`make docs-c4-export` renders it at `/architecture/` of the documentation site" |
