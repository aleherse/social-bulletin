# ADR-0029: Adopt DBML Generated From The Database As The Schema Reference

- Status: Accepted
- Date: 2026-12-13

## Context

The schema is built by raw-SQL Doctrine migrations (ADR-0009),
so no single file says what the tables look like once all of them have run.
People and agents need that picture before they write a query or a migration,
and it is only trustworthy if it cannot drift from the migrations.
A hand-maintained document would drift, so the reference has to be generated from the database itself
and checked by the merge gate (ADR-0015).

DBML is a plain-text schema language that diffs well in review,
and `@dbml/cli` can produce it from PostgreSQL in two ways:
`db2dbml` reads a live connection but drops expression indexes such as `LOWER(email)`,
while `sql2dbml` reads `pg_dump` output and keeps expression indexes, named checks and comments.

## Decision

The schema reference SHALL be one DBML document, `apps/docs/sources/database/schema.dbml`,
generated from the migrated database and never edited by hand.

- `make schema` SHALL generate it from the development database, after `make db` has applied the migrations:
  `pg_dump --schema-only` of the `bulletin` schema (ADR-0000), without `doctrine_migration_versions`,
  piped through `sql2dbml --postgres` from `@dbml/cli`,
  behind a header saying the file is generated and a `Project` block naming the project and the database.
  `pg_dump` runs in the `postgres` container and `sql2dbml` in `node`.
- The prose in the document SHALL come from `COMMENT ON TABLE` and `COMMENT ON COLUMN` in the migrations,
  which `sql2dbml` turns into DBML notes.
- Timestamps SHALL be `TIMESTAMP` columns holding UTC (ADR-0030),
  a type `sql2dbml` writes exactly as the database holds it.
- `make schema-check` SHALL fail when the document differs from a fresh dump.
  It needs a migrated database, so it SHALL run in the gate's `suites` stage after the build stage's `make db`,
  not among the `LINT_CHECKS`.
- `make docs-lint` SHALL validate the document with `@dbml/core`.
- `make docs-build` SHALL render it at `/database/` of the documentation site (ADR-0028)
  by writing it into `apps/docs/database/index.html`,
  a static page that parses it in the browser with `@dbml/core` and draws ER diagrams with Mermaid.
  The page SHALL list every table, column, index, check, relationship and enum,
  with a URL for each view and search over names and notes.
- `@dbml/core`, `mermaid`, `marked` and `dompurify` SHALL be pinned to exact versions
  and copied into the site from `node_modules`, since the page runs them in the browser.
- A migration that changes the structure SHALL regenerate the document in the same change (`database-migrations-0001`).

## Consequences

- The gate rejects a migration committed without the document that matches it.
- Notes live in the database too, so `\d+` in `psql` shows the same text as the documentation site,
  and changing a note takes a migration rather than an edit to the document.
- `sql2dbml` writes `public.geometry` without the PostGIS subtype and SRID,
  and `character varying(n)` rather than `varchar(n)`; the migrations remain the place to read those details.
- `make schema-check` only checks what the development database holds.
  Run locally against a database that is behind the migrations, it reports drift until `make db` catches up;
  the gate always runs it on a freshly migrated database.
- The schema only changes with a migration, so it is embedded at build time rather than fetched:
  the page loads no data file, works from `file://`, and shows a new schema after `make docs-build`.
- `@dbml/core` ships modules only, so the build bundles it with esbuild.
  Its `Parser` imports the grammars of every SQL importer, about 20 MB the page never runs;
  the build replaces those modules with stubs, leaving a 0.6 MB script.
  An upgrade of `@dbml/core` that moves them needs the stubs' paths updated, or the bundle grows back.
- Mermaid is loaded only when a diagram is shown.
  With more than 40 tables the overview draws one diagram per TableGroup (or schema),
  and a group that large waits for a click.
- `@dbml/cli` brings database drivers that `sql2dbml` never uses; `oracledb`'s install script is denied in `allowScripts`.
- The vendored `dbml-database-docs` skill names `db/schema.dbml` and `scripts/check-schema-drift.sh`;
  this ADR and `database-migrations-0001` override both.
