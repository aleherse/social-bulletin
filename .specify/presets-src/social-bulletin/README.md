# Social Bulletin preset for Spec Kit

Spec Kit's upstream commands treat tests as optional and know nothing of this project's layers.
This preset points them at `.specify/memory/constitution.md` instead:
tests are mandatory in every layer a feature touches (Principle I),
each layer in its own tool (Principle II, whose table is the only list of layers, tools and locations),
a finished feature's requirements are promoted into `docs/specs/` (Principle III),
and comments are exceptional (Principle V).

It changes as little as it can, so upstream improvements keep arriving:

| Contribution        | Strategy          | What it adds                                                          |
|---------------------|-------------------|-----------------------------------------------------------------------|
| `plan-template`     | replace-section   | Constitution Check: gates from the constitution, Layers-touched table |
| `speckit.plan`      | append            | stops when the installed preset is missing or stale                   |
| `speckit.specify`   | prepend           | feature branch first; allowed spec statuses; testable scenarios       |
| `speckit.tasks`     | append            | test tasks mandatory and first; overrides upstream's optional tests   |
| `speckit.implement` | append            | tests seen failing first; comment discipline                          |
| `speckit.analyze`   | append            | test-coverage pass, severity escalations, coverage-by-layer table     |
| `speckit.converge`  | append            | untested layers as findings; tests first; then promotion tasks        |

No template is copied whole: `/speckit-tasks` only borrows its template's layout and writes every line itself,
so the `speckit.tasks` addendum is enough to make tests mandatory.

Never restate the constitution here: refer to its principles, so a constitution change needs no preset change.
Never edit `.specify/templates/` or `.claude/skills/speckit-*` by hand: the next upgrade overwrites them.
`make speckit` (part of `make init`, so every Worktrunk worktree gets it) installs this folder into `.specify/presets/`,
which git ignores; Spec Kit reads the plan template from there at run time.
`/speckit-plan` stops and asks for `make speckit` when that copy is missing or its `version` is behind this one's.
Spec Kit itself runs in the `speckit` tools container, pinned in `docker/speckit/Dockerfile`: nothing to install on the host.
No Spec Kit extension is installed (ADR-0031): branches come from Worktrunk, commits from the `commit-changes` skill.

## Changing the preset

1. Edit the files here, and bump `version` in `preset.yml`: that is how other checkouts notice they need `make speckit`.
2. Run `scripts/speckit-upgrade/speckit-upgrade.sh <current version>`, e.g. `v1.5.1`:
   it reinstalls the preset and rebuilds the skills without changing the Spec Kit version.
3. Check the result with `docker compose --profile tools run --rm speckit preset resolve <name>`,
   which lists the layers of a template or command.

## Upgrading Spec Kit

Run `scripts/speckit-upgrade/speckit-upgrade.sh` (or pass a release tag); its header lists the steps.
Upstream changes to the commands and to the rest of `plan-template` arrive on their own.
The script lists any upstream change to `plan-template`, whose Constitution Check section the preset replaces:
port what is useful into `templates/plan-constitution-check.md`, then run the script again.
