
*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

[One checkbox per principle in `.specify/memory/constitution.md`, each naming that principle's MUST statements this feature has to meet. Confirm each, or record a justified violation in Complexity Tracking.]

Architecture boundaries (hexagonal layering, deptrac, FSD imports) are not a constitutional gate:
ADR-0005 and ADR-0007 govern them and `make lint` enforces them.
Principle III covers consulting those ADRs.

**Layers touched by this feature** (Principles I and II; take each layer's tool and location from Principle II's table):

| Layer | Touched? | Test tool | Test location |
|-------|----------|-----------|---------------|
| `packages/core` domain logic | [yes/no] | [tool] | [location] |
| `apps/api` below HTTP | [yes/no] | [tool] | [location] |
| `apps/api` HTTP behaviour | [yes/no] | [tool] | [location] |
| `apps/web` components, hooks, pures | [yes/no] | [tool] | [location] |
| End-to-end user journeys | [yes/no] | [tool] | [location] |

[Every touched layer gets test tasks in its tool; leaving one out needs a written waiver in tasks.md naming the layer and the reason.]

