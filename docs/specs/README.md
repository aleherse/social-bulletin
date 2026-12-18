# Requirements and tracing (proof of concept)

Requirements here are written in [EARS](https://alistairmavin.com/ears/)
with [BCP 14](https://www.rfc-editor.org/info/bcp14) keywords,
in [OpenFastTrace](https://github.com/itsallcode/openfasttrace) (OFT) Markdown.
OFT traces each requirement to the API contract, the code and the tests that cover it,
and fails when a link is missing or out of date.

This is a proof of concept covering one feature, submitting a movement.
It is not wired into `make ci`.

## Structure

| Path                       | Holds                                                                  |
|----------------------------|------------------------------------------------------------------------|
| `glossary.md`              | Systems, actors and domain terms; a requirement's subject comes from here |
| `features/<feature>.md`    | One `feat` item per feature, with `Needs: req`                          |
| `reqs/<feature>.md`        | The feature's `req` items, each with `Covers:` its `feat`               |

The trace chain is `feat` → `req` → `api`, `impl`, `utest`, `itest`, `atest`, `etest`:

| Artifact type | Covered by                                                          | Where                                             |
|---------------|---------------------------------------------------------------------|---------------------------------------------------|
| `api`         | an OpenAPI operation or AsyncAPI notification                        | the controller's `#[Route]`, `apps/api/config/asyncapi.yaml` |
| `impl`        | the code that does the work                                          | `apps/api/src`, `packages/core/src`, `apps/web/src` |
| `utest`       | a PHPSpec example or a Vitest test                                   | `packages/core/spec`, `apps/web/src/**/*.test.ts(x)` |
| `itest`       | a PHPUnit integration test (kernel and database, no HTTP)            | `apps/api/tests/Integration`                       |
| `atest`       | a Behat scenario (the HTTP contract)                                 | `apps/api/features`                                |
| `etest`       | a Playwright journey                                                 | `apps/web/e2e`                                     |

A requirement's `Needs:` lists only the types that apply.
Follow the constitution's test pyramid (Principle II):
an error case needs the lowest layer that proves it, not every layer;
a happy path needs `etest`;
a web-app-only requirement needs no `api`.

## Writing a requirement

<!-- oft:off -->
```markdown
### Only a draft can be submitted

`req~submit-rejects-non-draft~1`

If an author submits a movement whose status is not `draft`,
then the API MUST reject the submission with HTTP status 409.

Covers: feat~submit-movement~1

Needs: api, impl, utest, atest
```
<!-- oft:on -->

- **ID**: `req~<kebab-name>~<revision>` on a line of its own, under a short heading.
- **One EARS sentence**, in one of these patterns
  (clauses of a complex requirement go Where → While → When/If):

  | Pattern            | Shape                                                    |
  |--------------------|----------------------------------------------------------|
  | Ubiquitous         | The `<system>` `<KEYWORD>` `<response>`.                  |
  | Event-driven       | When `<trigger>`, the `<system>` `<KEYWORD>` `<response>`. |
  | State-driven       | While `<state>`, the `<system>` `<KEYWORD>` `<response>`.  |
  | Unwanted behaviour | If `<condition>`, then the `<system>` `<KEYWORD>` `<response>`. |
  | Optional feature   | Where `<feature>`, the `<system>` `<KEYWORD>` `<response>`. |

- **Exactly one keyword** in capitals: MUST, MUST NOT, SHOULD, SHOULD NOT or MAY.
  Never write must, shall, should, may, required or optional in lower case in the sentence.
- **The subject** is a glossary term, usually "the API" or "the web app".
- **Atomic and measurable**: one response, none of the vague words in `scripts/req-lint/req-lint.json`.
- **SHOULD / SHOULD NOT** need a `Rationale:` saying when deviating is acceptable.
- **Unclear behaviour** is marked `[TBD: …]` in a `Comment:` and listed under "Open questions";
  never invent it.
- Keep the BCP 14 conventions paragraph at the top of every requirements file.
- Use semantic line breaks; the linter joins the lines of a sentence.

**Changing a requirement**: change its wording and bump its revision (`~1` → `~2`).
Every tag still pointing at `~1` is then reported as outdated
until someone checks that the covering code or test still fits and updates the tag.

**Behaviour that spans the API and the web app**: write one requirement per system,
each with that system as its subject and only that system's `Needs:`.
For example, the API rejecting an empty description
and the web app showing the error the API returns are two requirements:

| Requirement                                                                                   | Needs                    |
|-----------------------------------------------------------------------------------------------|--------------------------|
| If an author submits a draft whose description is empty, then the API MUST reject the submission with HTTP status 400. | `api, impl, utest, atest` |
| If the API rejects a submission, then the web app MUST show the error message the API returns. | `impl, utest`            |

One requirement with `impl` tags on both sides would trace,
but its report could not say which side lost its coverage,
and its sentence would need two subjects.
A web app requirement that reacts to an API contract,
such as refetching when a `MovementChanged` notification arrives,
does not need `api` either:
the contract covers the publishing requirement, not every consumer.

## Tagging

A tag is `[<type>->req~<name>~<revision>]`,
placed directly above what covers the requirement:
in PHP as the argument of a `#[Trace]` attribute,
in every other language in a comment.
Tag at method or test level, never a whole class or file,
so the trace names the exact example or test.
In the web app, where components are functions,
tag the component, the hook, or the statement that decides the behaviour
(`submit-movement-button.tsx` tags its `status !== 'draft'` guard).
TypeScript has no attribute for functions, so web app tags stay comments;
ESLint's `sonarjs/no-commented-code` accepts them, because a tag does not parse as a statement.
Never tag generated files (`apps/docs/sources/api/openapi.json`, `apps/docs/sources/event/asyncapi.json`).
One tag per line; several requirements may tag the same element.

<!-- oft:off -->
| Artifact                         | Tag                                                                                     |
|----------------------------------|-----------------------------------------------------------------------------------------|
| PHP implementation               | `#[Trace('[impl->req~…~1]')]` on the method (or the constant that decides an HTTP status), after its docblock |
| OpenAPI operation                | `#[Trace('[api->req~…~1]')]` above the controller's `#[JsonApi]`/`#[Route]` attributes     |
| AsyncAPI notification            | `# [api->req~…~1]` above the notification's entry under `notifications:` in `apps/api/config/asyncapi.yaml` |
| PHPSpec example                  | `#[Trace('[utest->req~…~1]')]` on the `it_…` method                                        |
| PHPUnit integration test         | `#[Trace('[itest->req~…~1]')]` on the `test…` method                                       |
| Behat scenario                   | `# [atest->req~…~1]` on the line above `Scenario:`                                         |
| Playwright journey               | `// [etest->req~…~1]` above the `test(…)` call                                             |
| Vitest test                      | `// [utest->req~…~1]` above the `it(…)` call                                               |
| Frontend implementation          | `// [impl->req~…~1]` above the statement or function that implements it                   |
<!-- oft:on -->

Notes:

- This API has no `#[OA\…]` attributes:
  `JsonApiRouteDescriber` documents each operation from its `#[Route]` and `#[JsonApi]`,
  so the `api` tag sits above those.
  Keep `api` tags (the contract) and `impl` tags (the work) on separate elements.
- `asyncapi.yaml` holds only the hand-written half of the AsyncAPI document;
  `make asyncapi` adds what `NotificationDescriber` reads from the PHP class.
  YAML comments do not reach `asyncapi.json`.
- OFT 4.12 or newer reads `.tsx` and `.jsx`; 4.7 or newer reads Gherkin `.feature` comments.
- PHP uses `SocialBulletin\Core\Domain\Helper\Trace` rather than comments:
  ECS's `CommentedOutCodeSniff` (the mechanical half of constitution Principle V)
  reads `// [impl->…]` as commented-out code.
  OFT does not parse PHP; it finds the tag by its text,
  so keep each tag a single string literal on the attribute's own line.
  `Trace` rejects any other form when reflected, and has its own Deptrac layer so every layer may carry it.
  The attribute is inert: nothing reads it at runtime.
- Never write a literal tag where it is not meant to count, such as a test fixture or an error message:
  OFT reads it as real coverage and reports an orphan. Build it with `sprintf` instead.

## Commands

| Command              | Does                                                                                       |
|----------------------|--------------------------------------------------------------------------------------------|
| `make req-lint`      | Lints `docs/specs/reqs` and the FR mappings of Implemented specs under `specs/` with `scripts/req-lint` (PHP container); exits 1 on any error |
| `make req-trace`     | Runs OFT (`docker/oft`, the `oft` service under the `tools` profile): writes `var/oft/trace.html`, prints the plain report and exits non-zero unless the trace is clean |
| `make openapi-check` | Regenerates `openapi.json` from the attributes and fails if the committed file differs      |
| `make asyncapi-check`| Regenerates `asyncapi.json` from `asyncapi.yaml` and the notification classes and fails if it differs |

OFT has no exclude option and scans each input path recursively,
so `OFT_INPUTS` in the `Makefile` lists only source and test folders.
Add a folder there when a new kind of artifact gets tags.

The linter's own tests have no `make` target; run them with `apps/api`'s PHPUnit:

```sh
docker compose run --rm --no-deps php apps/api/vendor/bin/phpunit --configuration scripts/req-lint/phpunit.dist.xml
```

## Reading the reports

### Linter

One line per finding, `file:line: severity [rule] requirement-id: message`:

```text
docs/specs/reqs/x.md:7: error [glossary-subject] req~bad-wording~1: the subject "database" is not a term in the glossary
docs/specs/reqs/x.md:37: warning [compound-response] req~bad-compound~1: the response contains "or": split it if it states more than one response
```

| Rule                | Severity | Checks                                                                |
|---------------------|----------|-----------------------------------------------------------------------|
| `ears-pattern`      | error    | one sentence, one EARS pattern, clauses in order, "then" only after If |
| `bcp14-keyword`     | error    | exactly one BCP 14 keyword in capitals                                 |
| `bcp14-case`        | error    | no BCP 14 keyword in lower or mixed case                               |
| `glossary-subject`  | error    | the main clause's subject is a glossary term                           |
| `vague-word`        | error    | none of the words in `scripts/req-lint/req-lint.json`                             |
| `should-rationale`  | error    | SHOULD / SHOULD NOT come with a `Rationale:`                           |
| `id`                | error    | the ID's name is kebab-case                                            |
| `compound-response` | warning  | " and " / " or " in the response                                       |
| `tbd`               | warning  | a `[TBD: …]` marker                                                    |
| `fr-mapping`        | error    | each FR of an Implemented spec ends with `→ req~name~N` or `→ not promoted: <reason>`; with `--spec`, for a spec being promoted, the named items exist |

### Trace

Each line of OFT's plain report starts with `ok` or `not ok`:

```text
not ok [ in:  5 /  5 ✔ | out:  1 /  1 ✔ ] req~submit-hides-other-users-movement~1 (api, atest, impl, -itest, utest)
```

- `in` counts the tags covering the item, `out` the items it covers.
- The brackets list the needed artifact types:
  `-itest` means nothing covers it at that level;
  `+itest` means a tag supplies a type the item does not need.
- `[outdated]` and `[orphaned]` mark tags pointing at an old revision or an unknown ID.
- `not ok (transitive)` on the `feat` means one of its requirements has a defect.
- The last line totals the items and defects.

`var/oft/trace.html` shows the same trace, browsable, with every item's links.

## Open decisions

Before rolling this out beyond the proof of concept:

- **Requirements in `openapi.json`.** `JsonApiRouteDescriber` could read the `api` tags of `#[Trace]`
  and publish them as an `x-requirements` extension on each operation.
- **Gate.** Add `req-lint` and `req-trace` to `LINT_CHECKS` once every traced requirement is covered.
- **ADR.** Adopting EARS, BCP 14 and OFT is a decision for `docs/decisions/`.
