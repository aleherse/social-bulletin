## Project rules: tests and requirements in convergence (Constitution I, II and III, ADR-0032)

These rules extend steps 4 and 7 above. They never relax an upstream check.

### Assessing the codebase (step 4)

Principle I makes tests first-class, so behaviour without a test is not converged.
For each layer the plan's **Layers touched** table marks as touched,
check that the feature's behaviour in that layer is proven in the tool and location the constitution's Principle II table gives for it.

- Behaviour with no test in its layer's tool is a `missing` finding, sourced `Constitution I`.
- A user story whose happy path has no Playwright journey is a `missing` finding, sourced to the story (e.g. `US2`).
- A case proven in a tool above the lowest one that can prove it, as well as in that lower tool,
  is a `contradicts` finding, sourced `Constitution II`: the fix removes the higher-layer test, it never adds one.
- A green suite is not evidence: check that a test exercises the new code, not that the suite passes.

Principle III makes promotion part of finishing a feature: it is the last piece of work, so check it only when nothing above, or upstream, finds a gap.
Every functional requirement (`FR-NNN`) in `spec.md` must end with `→ req~name~N`
(several separated by commas, each an item in `docs/specs/`)
or `→ not promoted: <reason>` (e.g. dropped during clarification, or covered by another FR).
Each FR that ends with neither, or names a requirement that does not exist, is a `missing` finding sourced `Constitution III, ADR-0032`,
and so is a fully mapped spec whose `**Status**` is not yet `Implemented`.

### Writing convergence tasks (step 7)

- For every finding that needs new or changed behaviour, emit the test task first and its implementation task right after it,
  so `/speckit-implement` writes the test and observes it failing before the code exists.
- Name the tool and the path in every test task, e.g.
  `- [ ] T043 Add a PHPSpec example in packages/core/spec/Domain/Movement/MovementSpec.php proving a proposed movement cannot be submitted again per FR-004 (missing)`.
- Put each case in the lowest layer that can prove it; never add a higher-layer test for a case a lower layer already proves.

For `Constitution III, ADR-0032` findings, emit these tasks in order, each following `docs/specs/README.md`:

1. Write each unmapped FR's requirements in the feature's file, `docs/specs/<area>/<feature>.md`:
   one EARS sentence per system, with SHALL or SHALL NOT where the FR says MUST or MUST NOT,
   and `Needs:` listing only the artifact types whose code and tests exist.
   Create the file, with the feature's `feat` item, when the feature has none.
   List each FR, or part of one, left without a requirement in the file's closing `## Not promoted` section, with the reason.
   E.g. `- [ ] T051 Write req~submit-rejects-non-draft~1 in docs/specs/movements/submit-movement.md per FR-004, Constitution III, ADR-0032 (missing)`.
2. Tag the code and tests that cover each new requirement: `#[Trace]` in PHP, a comment elsewhere.
   Promotion adds no test. Replace any code comment that cites the FR number with the tag.
3. End each FR line in `spec.md` with its mapping.
4. Run `docker compose run --rm --no-deps php php /app/scripts/req-lint/req-lint.php specs/<feature>/spec.md`,
   which also checks that every mapped requirement exists, and `make req-trace`, until both are clean;
   then set the spec's `**Status**` to `Implemented`.
