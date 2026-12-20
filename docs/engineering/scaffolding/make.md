## Command surface: Makefile first

All development commands run through `make`,
which delegates to `docker compose run --rm` —
never run PHP, Composer, npm, or database tools on the host.
`make help` lists every target.

The ones agents need most:

| Command           | Purpose                                                                          |
|-------------------|----------------------------------------------------------------------------------|
| `make init`       | Prepare or update everything; idempotent                                         |
| `make up`         | Start the stack, wait for health, print the URLs                                 |
| `make urls`       | Reprint the stack's addresses                                                    |
| `make ci`         | The full gate CI runs: the only verdict                                          |
| `make ci-stages`  | List the gate's stages                                                           |
| `make ci-stage`   | Diagnose one stage: `make ci-stage STAGE=php-stan`                               |
| `make db`         | Rebuild the dev and test databases and the DSLR snapshot                         |
| `make tests`      | Full suite: PHPSpec, Behat, Vitest, Playwright                                   |
| `make php-unit`   | PHPSpec for `packages/core`                                                      |
| `make api-tests`  | Behat for `apps/api` (needs a `make db` snapshot)                                |
| `make web-unit`   | Vitest for `apps/web`                                                            |
| `make web-e2e`    | Playwright against the real API                                                  |
| `make lint`       | All linters in parallel; narrow with `FILES="..."`                               |
| `make console`    | Symfony console (`make console cmd="cache:clear"`)                               |
| `make docs-build` | Render the docs landing page, OpenAPI (Scalar, `/api/`), AsyncAPI (`/event/`), the DBML schema (`/database/`), the C4 model (Structurizr, `/architecture/`) and the requirements trace (OpenFastTrace report, `/requirements/`) to `apps/docs/dist` |
| `make docs-c4-validate` | Validate the C4 model, `apps/docs/sources/architecture/c4_model.dsl`; `make docs-build` renders it at `/architecture/` |
| `make openapi`    | Regenerate `apps/docs/sources/api/openapi.json`; `make openapi-check` fails when it is stale |
| `make map-data`   | Build the real places from OpenStreetMap                                         |
| `make map-import` | Load the built places into the dev database                                      |
| `make db-tunnel`  | Host-side: tunnel `localhost:15432` to the shared platform database (needs the AWS CLI and Session Manager plugin) |
| `make infra-test` | Infrastructure tests: CDK template assertions and the realtime authorizer (node:test) |
| `make realtime-test` | Tests of the local AppSync Events stand-in (node:test) |
| `make asyncapi`   | Regenerate `apps/docs/sources/event/asyncapi.json`; `make asyncapi-check` fails when it is stale |
| `make req-trace`  | Trace `docs/specs` to the code and tests with OpenFastTrace; part of `make ci` |
| `make requirements` | Regenerate `apps/docs/sources/requirements/trace.html`, the trace's HTML report; `make requirements-check` fails when it is stale |
| `make speckit`    | Reinstall the Spec Kit preset from `.specify/presets-src` (part of `make init`); rerun it after a pull that changes the preset |
| `make schema`     | Regenerate `apps/docs/sources/database/schema.dbml` from the migrated dev database (after `make db`); `make schema-check` fails when it has drifted |
