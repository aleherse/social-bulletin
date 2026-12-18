---
description: "Perform a non-destructive cross-artifact consistency, test-coverage, and quality analysis across spec.md, plan.md, and tasks.md after task generation."
---

## Project rules: test coverage (Constitution Principles I and II)

These rules extend the steps above. Apply them in the same run; they never relax an upstream check.

### Extra context to load

- **From plan.md:** the Constitution Check gates and the **Layers touched** table
  (which layers of the constitution's Principle II table the feature affects, and the tool named for each).
- **From tasks.md:** which tasks are test tasks, the layer each covers, and any written waiver declining a layer.

### Extra semantic model: test coverage mapping

For each layer the plan says the feature touches, record the test tasks covering it.
The constitution's Principle II table gives each layer's tool and location:
infer a task's layer from its target path against that table, and also from an explicitly named tool,
since a task may say "with Vitest coverage" without naming a file.

A task that names a tool but no path still counts as covering that layer;
flag the missing path separately as underspecification (pass C).
Also map each user story to the end-to-end journey task(s) that exercise it.

### Extra detection pass G: test coverage gaps

Principle I makes tests first-class, so an untested layer is a MUST violation, not a style note. Check each of these:

- **Untested layer**: a layer the plan marks as touched with no test task in its Principle II tool.
  This is the pass's primary purpose — a feature whose `apps/web` work has Vitest tasks but no Playwright journey is a gap
  even though every other suite is covered.
- **Story without a happy-path journey**: a user story in spec.md whose successful path has no end-to-end task in `apps/web/e2e/`.
  Playwright is the only layer exercising the compiled frontend against the real API.
  Judge this on happy paths only — a story needs one journey, not one per case.
- **Redundant higher-layer coverage** (Principle II pyramid): an error, edge, or validation case tested at a layer above the lowest one that can prove it —
  a domain rule with both a PHPSpec example and a Behat scenario, a case below HTTP in both PHPUnit and Behat,
  or a form validation message asserted in both Vitest and Playwright.
  Report as redundancy to remove, not as a coverage gap. Do not recommend adding higher-layer tests for cases a lower layer already proves.
- **Ordering violation**: a test task appearing after the implementation task it covers,
  or an implementation task whose story has no preceding test task.
- **Undeclared layer**: tasks touching a layer the plan's Layers-touched table says is untouched
  (the plan understated scope, so its gates were never applied to that layer).
- **Silent omission**: a layer skipped without the written waiver Principle I requires.
  A waiver naming the layer and the reason is compliant; silence is not.
- **Unverifiable acceptance scenario**: an acceptance scenario phrased so no test could assert it (no concrete input, or no observable outcome).

Do not treat a green suite or a `make tests` task as evidence of coverage; a suite that never exercises the new code passes regardless.

### Severity escalations

On top of the severity heuristic above:

- **CRITICAL**: a touched layer with no test task and no written waiver (Principle I).
- **HIGH**: a user story with no end-to-end journey; a test task ordered after the implementation it covers.
- **MEDIUM**: a layer touched by tasks but undeclared in the plan's Layers-touched table.
- **LOW**: an error case duplicated at a higher layer than needed (pyramid redundancy).

### Extra report content

After the requirement coverage table, always emit:

**Test Coverage by Layer:** (Constitution Principle I)

One row per layer of the constitution's Principle II table, in its order, with the tool it names:

| Layer | Touched? | Tool | Test task IDs | Verdict |
|-------|----------|------|---------------|---------|
| … | yes/no | … | | covered / **GAP** / waived |

Follow it with a per-story line: each user story and the journey task covering it, or **GAP** where none exists.

Add to the metrics: layers touched vs. layers with test tasks (e.g. 4/5), and user stories with an end-to-end journey (e.g. 2/3).

In Next Actions, if any layer shows **GAP**, name the missing test task explicitly,
e.g. "Add a Playwright journey task for US2 in `apps/web/e2e/`" — an untested layer blocks implementation under Principle I.

Never report a clean bill of health while a touched layer is untested: Principle I is a MUST, and a coverage gap outranks a tidy artifact set.
