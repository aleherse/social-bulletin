# ADR-0032: Trace EARS Requirements to Code and Tests with OpenFastTrace

- Status: Accepted
- Date: 2026-12-18

## Context

A feature's requirements live in its Spec Kit spec, which is history once the feature is merged ([ADR-0031](ADR-0031-adopt-spec-kit-as-the-feature-workflow.md)).
Nothing then says what the system must do, or which code and tests prove it.

[OpenFastTrace](https://github.com/itsallcode/openfasttrace) (OFT) links requirements to the code and tests tagged with their ID,
and fails when a link is missing or out of date.
[EARS](https://alistairmavin.com/ears/) patterns keep the requirements themselves unambiguous.

## Decision

The system's requirements SHALL live in `docs/specs/` in OFT Markdown, traced with OFT.
`docs/specs/README.md` holds the writing and tagging conventions.

- Each requirement SHALL be one EARS sentence with exactly one SHALL or SHALL NOT in capitals,
  whose subject is a system from `docs/specs/glossary.md`.
  Behaviour that spans the API and the web app SHALL be two requirements, one per system.
- The trace chain SHALL be `feat` → `req` → `api`, `impl`, `utest`, `itest`, `atest`, `etest`.
  A requirement SHALL need only the types that apply,
  following the constitution's test pyramid: the lowest layer that proves it, and `etest` for a happy path.
- Code and tests SHALL carry a tag such as `[impl->req~name~1]` on the method or test that covers the requirement:
  in PHP as the argument of the `#[Trace]` attribute, because ECS reads a tag comment as commented-out code;
  elsewhere in a comment.
  Code SHALL NOT cite a Spec Kit `FR-` number.
- Changing a requirement's meaning SHALL bump its revision, so every tag on the old revision is reported until checked.
- OFT SHALL run from the `docker/oft` image, pinned at 4.12 or later (earlier releases skip `.tsx`);
  `scripts/req-lint` SHALL check, with PHP's standard library only, what has one right answer:
  a kebab-case ID, exactly one SHALL or SHALL NOT in capitals, and a subject from the glossary.
  The EARS pattern and measurable wording are left to review.
- When `/speckit-converge` finds nothing else left to build, the preset's converge addendum SHALL append promotion tasks,
  which `/speckit-implement` carries out: write the feature's functional requirements into `docs/specs/`,
  tag the code and tests that cover them, end each FR in the spec with `→ req~name~N` (one or more)
  or `→ not promoted: <reason>`, and set the spec's status to Implemented.
  Converge itself only appends tasks, as upstream requires.
  The last task runs `req-lint` on the spec, which also requires every requirement it names to exist.
- `make req-trace` SHALL be part of `make ci` ([ADR-0015](ADR-0015-adopt-make-ci-merge-gate.md)).
  It scans the whole repository, so it stays out of the hooks ([ADR-0014](ADR-0014-adopt-lefthook-git-hooks.md)).
- `make requirements` SHALL regenerate the trace's HTML report, `apps/docs/sources/requirements/trace.html`,
  served at `/requirements/` of the documentation site
  ([ADR-0028](ADR-0028-adopt-one-documentation-site-for-generated-references.md)),
  and `make requirements-check`, part of `make ci`, SHALL fail when it is stale.
  The report gives each item's file and line, so moving a tagged line makes it stale.
- `req-lint` SHALL run only as converge's last promotion task, not in `make ci`, the hooks or the `Makefile`:
  it is not a check developers run, and once a spec is promoted, `req-trace` guards what it promised.
  It SHALL fail when the spec being promoted has an FR with neither mapping.

## Consequences

- Every requirement of the system is in one place, and the merge gate fails when one loses its code or tests.
- Nothing checks a requirement's wording after promotion,
  and renaming or deleting a requirement can leave a dangling `→ req~…` in an archived spec.
- A requirement exists twice while its feature is built, as an FR and then as a `req`; promotion is a step of its own.
- Tags are plain strings: OFT counts a literal tag wherever it appears, so a fixture or message must build it at runtime.
- `OFT_INPUTS` in the `Makefile` lists the folders OFT scans; a new kind of tagged artifact needs its folder added.
- Running OFT adds a Java image to the tools profile.
- Publishing requirements on the documentation site or in `openapi.json` is left for later.
