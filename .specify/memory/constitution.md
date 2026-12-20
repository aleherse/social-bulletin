<!--
SYNC IMPACT REPORT
==================
Version change: 2.4.0 → 2.5.0
Bump rationale: MINOR — materially expanded guidance. Principle III now covers
requirements as well as decisions and rules: `docs/specs/` is the source of
truth for what the system does today (ADR-0032), every change to user-visible
behaviour updates it in the same change (fixes included, though ADR-0031
exempts them from Spec Kit), trace tags move with the behaviour they cover, and
a feature is finished only once `/speckit-converge` has promoted its spec.

Principles modified:
  III. Decisions And Rules Are Written Down, Then Followed
       → Decisions, Rules And Requirements Are Written Down, Then Followed
       — three requirement bullets; rationale extended.
Sections modified:
  Testing Standards — "list all four" corrected to five (slip from 2.4.0).
  Development Workflow & Quality Gates — `/speckit-converge` row added; the
       merge gate names `live`, not `main`; story traceability is proven by
       the OFT trace that `make ci` runs, not by review alone.

Current principles:
  I.   Tests Are First-Class Citizens (NON-NEGOTIABLE)
  II.  Every Layer Is Tested In Its Own Tool
  III. Decisions, Rules And Requirements Are Written Down, Then Followed
  IV.  Automated Gates Over Human Vigilance
  V.   Code Explains Itself; Comments Are Exceptional

Sections added: none
Sections removed: none

Templates and commands (not modified by this amendment; review separately):
  ⚠ .specify/presets-src/social-bulletin — the converge project rules source
     promotion findings to ADR-0032; they may also cite Constitution III.
  ✅ .specify/templates/spec-template.md — no change; specs cite no principle titles
  ✅ AGENTS.md (CLAUDE.md symlink) — no change; already describes docs/specs/

Standing note (from 2.0.0): dropping the original Principle III did not delete
the rule from the project. The hexagonal boundary remains specified by ADR-0005
and docs/engineering/backend/hexagonal.md, and stays mechanically enforced by
deptrac via `make lint`. It simply no longer carries constitutional force.

Deferred items:
  - A replacement architectural principle is expected in a future amendment.
    Until it lands, architecture questions defer to the ADRs.
  - Principle V is enforced by review, not by a linter. If a mechanical check
    proves feasible, it belongs under Principle IV as an automated gate.

--- History ---
1.0.0 (2026-08-09): Initial ratification; five principles adopted.
2.0.0 (2026-08-09): Principle III removed; IV and V renumbered.
2.1.0 (2026-08-09): Principle II expanded with the test pyramid rule.
2.2.0 (2026-08-19): Principle V added — comment discipline.
2.2.1 (2026-08-25): Principle III retitled to name rules alongside decisions.
2.3.0 (2026-09-23): `make ci` becomes the merge gate; ADRs corrected in place.
2.4.0 (2026-11-02): PHPUnit owns `apps/api` tests below HTTP; five suites.
2.5.0 (2026-12-20): Principle III covers requirements in `docs/specs/`.
-->

# Social Bulletin Constitution

## Core Principles

### I. Tests Are First-Class Citizens (NON-NEGOTIABLE)

Tests are deliverables, not follow-up work. They are planned, written, and
verified at every stage of the Spec Kit process — never bolted on afterwards
and never silently skipped.

- Every feature specification MUST express its acceptance scenarios in terms a
  test can assert.
- Every plan MUST state which test layers the feature touches.
- Every `tasks.md` MUST contain explicit test tasks, written before the
  implementation tasks they cover, for each layer the feature touches.
- Test tasks MUST be written first and MUST be observed failing before the
  implementing code is written.
- A task, story, or feature MUST NOT be marked complete while a layer it
  touches is untested. Omitting a layer is permitted only as an explicit,
  written waiver in `tasks.md` naming the layer and the reason.
- "The suite is green" is evidence only when the suite actually exercises the
  change. Adding a code path without adding coverage for it is a defect, even
  when every existing test passes.

**Rationale**: A passing suite that does not exercise the new code reads as
safety while providing none. This project shipped a full feature — three user
stories, backend and frontend — with `make tests` green and zero browser
coverage of it, because no task ever asked for that coverage. The gap was in
the process, not in anyone's diligence, so the process is where it is fixed.

### II. Every Layer Is Tested In Its Own Tool

ADR-0013 assigns one tool per layer, and a change MUST be tested in the tool
that owns the layer it changes:

| Layer changed                        | Tool                     | Location                |
|--------------------------------------|--------------------------|-------------------------|
| `packages/core` domain logic         | PHPSpec                  | `packages/core/spec/`   |
| `apps/api` HTTP behaviour            | Behat + JMESPath         | `apps/api/features/`    |
| `apps/api` below HTTP (repositories, providers, bus wiring) | PHPUnit | `apps/api/tests/Integration/` |
| `apps/web` components, hooks, pures  | Vitest + Testing Library | next to the source      |
| End-to-end user journeys             | Playwright               | `apps/web/e2e/`         |

- A feature that changes more than one layer MUST be tested in each layer it
  changes; passing coverage in a neighbouring layer is not a substitute.
- Component and journey assertions MUST use accessible queries (role, label,
  visible text), never CSS selectors or test-only attributes.

**The pyramid decides *which* case goes *where*.** Layer coverage says a layer
is exercised; it does not license testing every case at every level.

- **A case that needs the kernel or the database but no HTTP request** MUST be a
  PHPUnit test, never a Behat scenario (`test-integration-0002`); Behat asserts
  the HTTP contract only.
- **Error, edge, and validation cases** MUST be tested at the **lowest layer
  that can prove them**, and MUST NOT be repeated higher up. A rule enforced in
  the domain is proven by PHPSpec; that same rejection does not need a Behat
  scenario, a Vitest case, and a Playwright journey as well. Duplicating it
  buys no confidence and costs a slow test that breaks on unrelated changes.
- **Happy paths MUST be covered up the stack**, including end to end. Every
  user story in a spec MUST have a Playwright journey walking its successful
  path, because that is the only layer proving the compiled frontend, nginx,
  and the real API agree.
- Push a case higher **only when the higher layer is the lowest one that can
  prove it**: an HTTP status mapping, a serialization shape, a redirect, an
  authorization boundary spanning session and route — these are not domain
  facts, so their tests belong where the behaviour lives.

**Rationale**: Each tool proves something the others cannot. PHPSpec cannot
prove nginx serves the bundle; Vitest cannot prove the API contract holds.
Coverage in one layer routinely masquerades as coverage of the feature — but
the opposite failure is just as real: an end-to-end suite that re-litigates
every validation rule is slow, brittle, and buries the journeys that matter.
Test the rule once, low; test the journey end to end.

### III. Decisions, Rules And Requirements Are Written Down, Then Followed

- Structural changes MUST be checked against `docs/decisions/` first; diverging
  from an accepted ADR means correcting that ADR in the same change, not a quiet exception.
- Before writing code in an area, the matching `docs/rules/<category>/` file
  MUST be read and followed.
- A decision worth repeating — a review correction, a convention set by a diff —
  MUST be distilled into `docs/rules/` rather than left for the next
  contributor to rediscover.
- `docs/specs/` is the source of truth for what the system does today;
  `specs/` records past intent only. A change to user-visible behaviour MUST
  update the requirements it affects in the same change — fixes included, even
  though ADR-0031 exempts them from Spec Kit. A reworded requirement MUST get a
  new revision, and every tag pointing at the old one MUST be checked and
  updated (ADR-0032).
- Code and tests that cover a requirement MUST carry its tag. A tag MUST move
  with the behaviour it traces and MUST NOT be removed to make the trace pass.
- A feature is not finished until `/speckit-converge` has promoted its spec:
  every functional requirement maps to a `req~…` in `docs/specs/reqs/` or
  states why it was not promoted.
- Specification prose under `specs/` and `docs/` MUST use semantic line breaks
  so single-word edits produce single-line diffs.

**Rationale**: Undocumented conventions are relearned by every contributor, and
agents rediscover them by guessing. Writing them down once is cheaper than
enforcing them forever in review. Behaviour is no different: a spec archived
under `specs/` says what was intended, not what exists, and without one current,
traced statement of the system's behaviour every contributor reconstructs it
from the code.

### IV. Automated Gates Over Human Vigilance

- `make` targets are the only supported entrypoints for build, test, and lint;
  every check MUST be runnable through one.
- Lefthook gates MUST stay honest to their cost budget (ADR-0014): `pre-commit`
  fast checks only, `commit-msg` Conventional Commits, `pre-push` medium-cost
  checks. Full API and E2E suites MUST NOT run in hooks.
- Database state for tests MUST come from the DSLR `fixtures` snapshot. Behat,
  PHPUnit and Playwright restore it per scenario or test (the first two through
  `DatabaseSnapshot`, `test-integration-0003`); test runs MUST NOT recreate it.
- Commit messages MUST follow Conventional Commits.

**Rationale**: Gates a human has to remember are gates that fail on the busy
day. Anything worth checking is worth automating.

### V. Code Explains Itself; Comments Are Exceptional

Readable code needs no narration. A comment that restates what the code already
says is noise: it doubles the reading cost, drifts out of date without failing a
single test, and buries the few comments that genuinely carry information.
Naming and structure are the primary tools for clarity; a comment is what is
left when they cannot carry the meaning.

- Clarity MUST be pursued in the code first — rename, extract, restructure. A
  comment MUST NOT stand in for a name that could have been clearer or a
  function that could have been smaller.
- Comments MUST NOT restate the code, and MUST NOT repeat what a signature,
  a type, or a test already states. "Constructor", "loop over the movements",
  and "returns the user" are all deletions.
- A comment is warranted only when it carries what the code cannot: why a
  non-obvious choice was made, a constraint imposed from outside the file, a
  deliberate deviation, or a consequence that is not visible locally. For
  example `apps/web/src/pages/home/model/email.ts` opens with "Lightweight
  pre-submit check; the API remains the validation authority" — that ownership
  boundary is nowhere in the code.
- Machine-read annotations are not prose and are exempt: the PHPDoc types static
  analysis needs (`@param array<string, mixed>`, `@var array{…}`), `@throws`, and
  tool suppressions. Every suppression MUST state its reason, naming the case
  that makes it necessary (for example, which payload leaves a readonly
  property unassigned beside an `@phpstan-ignore property.uninitializedReadonly`).
- Commented-out code MUST NOT be committed. Version control already keeps it.
- Comments MUST be kept true. A comment contradicted by the code it sits above
  MUST be corrected or deleted in the same change, never left to rot.

**Rationale**: A wrong comment is worse than no comment, because it is believed.
The cheapest way to avoid wrong comments is to write few of them and make each
one earn its line — and the reader who has learned that every comment here says
something the code could not will actually read them.

## Testing Standards

These are the operational rules that make Principle I checkable.

**Fixtures**: `apps/api/features/fixtures.feature` holds only data that is
genuinely reusable across unrelated scenarios. Scenario-specific state belongs
in that scenario's own `Given` steps. `Given` steps MUST create data through
application code, never raw SQL.

**Assertions**: Behat `Then` steps use JMESPath against the JSON response.
Tests MUST NOT assert on backend message wording where that wording is a
translation key or subject to i18n; assert the error is surfaced and which
field it belongs to instead.

**Determinism**: Playwright runs single-worker against a restored snapshot and
MUST NOT depend on ordering between scenarios. `make web-e2e` builds the
frontend first so journeys always run against the compiled bundle nginx serves.

**Suite entrypoints**: `make php-unit`, `make api-integration`, `make api-tests`,
`make web-unit`, `make web-e2e`; `make tests` runs all five. Any document listing "how to run the
tests" MUST list all five or explain the omission.

## Development Workflow & Quality Gates

Tests are considered at each Spec Kit stage. Each stage carries an obligation:

| Stage             | Test obligation                                                        |
|-------------------|------------------------------------------------------------------------|
| `/speckit-specify`| Acceptance scenarios stated so a test can assert them                  |
| `/speckit-plan`   | Name the layers touched and the tool that will cover each              |
| `/speckit-tasks`  | Emit explicit test tasks per layer, ordered before their implementation |
| `/speckit-implement` | Write tests first, observe them fail, then implement                |
| `/speckit-analyze`| Flag any layer touched by the plan with no corresponding test task     |
| `/speckit-converge` | Promote every FR into `docs/specs/`, each requirement traced to its tests |

Before a feature branch merges to `live`:

- `make ci`, the full gate CI also runs (ADR-0015), MUST pass.
- The pull request description MUST name the gate that ran and what it ran over.
- Every user story in the spec MUST be traceable to at least one test that
  fails if the story regresses, through the requirements it was promoted into:
  the OFT trace `make ci` runs (`make req-trace`) MUST report no defects.

## Governance

This constitution supersedes conflicting practice elsewhere in the repository.
Where it disagrees with an ADR, whichever document is wrong MUST be corrected
in the same change, so the two are never left contradictory.

**Amendment procedure**: Amendments are made through `/speckit-constitution`,
which MUST update this file, propagate the change to
`.specify/templates/*.md`, and record a Sync Impact Report at the top of this
file. Amendments touching a principle MUST state their rationale in the
principle itself.

**Versioning policy**: Semantic versioning applies to this document.
MAJOR for removing or redefining a principle in a backward-incompatible way,
MINOR for adding a principle or materially expanding guidance,
PATCH for clarifications and wording that do not change obligations.

**Compliance review**: `/speckit-analyze` checks feature artifacts against these
principles. Reviewers MUST verify compliance on every PR. Complexity that
violates a principle MUST be recorded in the plan's Complexity Tracking table
with the simpler alternative that was rejected and why — an unjustified
violation blocks merge.

**Version**: 2.5.0 | **Ratified**: 2026-08-09 | **Last Amended**: 2026-12-20
