## Project rules: tests in convergence tasks (Constitution Principles I and II)

These rules extend steps 4 and 7 above. They never relax an upstream check.

### Assessing test coverage (step 4)

Principle I makes tests first-class, so behaviour without a test is not converged.
For each layer the plan's **Layers touched** table marks as touched,
check that the feature's behaviour in that layer is proven in the tool and location the constitution's Principle II table gives for it.

- Behaviour with no test in its layer's tool is a `missing` finding, sourced `Constitution I`.
- A user story whose happy path has no Playwright journey is a `missing` finding, sourced to the story (e.g. `US2`).
- A case proven in a tool above the lowest one that can prove it, as well as in that lower tool,
  is a `contradicts` finding, sourced `Constitution II`: the fix removes the higher-layer test, it never adds one.
- A green suite is not evidence: check that a test exercises the new code, not that the suite passes.

### Writing convergence tasks (step 7)

- For every finding that needs new or changed behaviour, emit the test task first and its implementation task right after it,
  so `/speckit-implement` writes the test and observes it failing before the code exists.
- Name the tool and the path in every test task, e.g.
  `- [ ] T043 Add a PHPSpec example in packages/core/spec/Domain/Movement/MovementSpec.php proving a proposed movement cannot be submitted again per FR-004 (missing)`.
- Put each case in the lowest layer that can prove it; never add a higher-layer test for a case a lower layer already proves.
