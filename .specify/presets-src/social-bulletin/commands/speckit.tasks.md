## Project rules: tests are mandatory (Constitution Principles I and II)

The constitution overrides the steps above, and the template's wording, wherever they call tests optional or "if requested":

- Generate test tasks for every feature, whether or not the spec asks for them.
  Title each story's test section `### Tests for User Story N (MANDATORY - write first, must fail)`,
  and state in the tasks.md header that tests are mandatory under Principle I.
- For each layer the plan's **Layers touched** table marks as touched, give every user story that changes the layer
  a test task in the tool and location Principle II's table gives for it.
  Leaving a touched layer untested needs a written waiver in tasks.md naming the layer and the reason.
- Order each story's test tasks before its implementation tasks; `/speckit-implement` must see them fail first.
- Put each error, edge, or validation case in the lowest layer that can prove it, and only there.
  Give each story's happy path a Playwright journey.
- Name the tool and the file path in every test task; ignore the template's sample paths such as `tests/unit/`.
- End the final phase with these tasks:
  - `[P]` end-to-end journeys covering every user story in the feature;
  - a coverage audit: for each layer the feature touched, confirm a test task exists and its test fails without the change, and record any waiver;
  - run the full test suite and the quickstart.md validation.
