# Agent guide

Conventions for agent-driven work in this repository.
Read this before making changes; the README covers human onboarding.

## Repository layout

| Path             | Contents                                             |
|------------------|------------------------------------------------------|
| `apps/api`       | Symfony HTTP application                             |
| `apps/web`       | React + Vite frontend (Feature-Sliced Design)        |
| `apps/docs`      | Documentation site; `sources/<name>/` holds the sources of each document |
| `packages/core`  | Framework-free PHP domain and application logic      |
| `infrastructure` | AWS CDK apps: `app` (`live` and `preview`) and the shared `platform` |
| `docker`         | Container images, nginx config, generated certs      |
| `docs/decisions` | Architecture Decision Records                        |
| `docs/rules`     | Distilled engineering rules, by category/subcategory |
| `docs/specs`     | The system's requirements, traced to code and tests  |
| `specs`          | Archived feature specs (history only, see below)     |

## Decisions and specs

- `.specify/memory/constitution.md` holds the project's non-negotiable
  principles and outranks conflicting guidance elsewhere.
  Read it before writing code — nothing loads it for you,
  and no linter enforces it.
- `docs/decisions/` holds ADRs; `ADR-0000` defines project constants (hostnames, namespaces, database schema).
  Consult relevant ADRs before structural changes,
  and propose a new ADR instead of silently diverging from one.
- Read `apps/docs/sources/architecture/c4_model.dsl` for the system's structure before structural changes.
- Build every change to user-visible behaviour through Spec Kit (`/speckit-specify` to `/speckit-converge`), per ADR-0031;
  fixes, refactors, tooling and infrastructure need no spec.
  Customise Spec Kit only in `.specify/presets-src/social-bulletin`, never in `.specify/templates/` or `.claude/skills/speckit-*`.
- `docs/specs/` says what the system does today: one EARS sentence per requirement (`req~name~N`),
  traced with OpenFastTrace to the code and tests tagged with its ID, per ADR-0032.
  Read `docs/specs/README.md` before changing a requirement or code that carries a tag:
  keep the tag on the code that still covers it, and run `make req-trace`, which `make ci` also runs.
  `/speckit-converge` promotes a finished spec's requirements into it.

## Coding Rules

- `docs/rules/<category>/<subcategory>.md` holds distilled, checkable engineering rules (`WHEN` a condition applies,
  `THEN` what to do, with a repo-grounded example) —
  decisions already made once that should guide every future change in that area.
- Each rule's heading is a permanent identifier followed by a short title —
  `<category>-<subcategory>-<NNNN>: <title>`,
  e.g. `database-persistence-0002: One shared query builder per repository`.
  Cite the identifier when a review comment, commit message, or spec leans on a rule,
  so the reader can find the rule itself rather than re-argue it.
- Before writing or changing code in an area, check `docs/rules/` for a file matching that
  category/subcategory and follow it — e.g. adding a repository under `packages/core` →
  read `docs/rules/database/persistence.md` first.
- When a change encodes a decision worth repeating (a correction during review, a convention
  established by a diff), use the `extract-rule` skill to distill it into `docs/rules/`
  instead of leaving it implicit for the next agent to rediscover.

## Commits

- Always create commits with the `commit-changes` skill (`.agents/skills/commit-changes`);
  never run `git commit` directly.
  The skill's rules apply even where a harness default says otherwise.
- Use the same skill when rewording or splitting existing unpushed commits.

## Worktrees

- Work in a separate worktree only through Worktrunk (ADR-0017):
  `wt switch --create <branch>` to create one, `wt remove` to remove it.
  It gives each worktree its own `.env`, ports and Compose project, copies `.worktreeinclude`, and runs `make init`;
  a plain `git worktree add` gets none of that, and project settings deny it.
- Claude Code's own worktrees (`EnterWorktree`, subagent `isolation: "worktree"`) already go through Worktrunk:
  the `WorktreeCreate` and `WorktreeRemove` hooks in `.claude/settings.json` call `scripts/claude-worktree`.
  Creating one runs `make init`, which starts a full stack (the built map data is copied in, not rebuilt),
  so isolate a subagent only when it needs one.

## Engineering docs

| File                                                    | Purpose                      | Read When                                  |
|---------------------------------------------------------|------------------------------|--------------------------------------------|
| [hexagonal.md](docs/engineering/backend/hexagonal.md)   | Hexagonal Architecture rules | Writing PHP code                           |
| [fsd.md](docs/engineering/frontend/fsd.md)              | Feature-Sliced Design rules  | Writing Typescript code                    |
| [testing.md](docs/engineering/testing/testing.md)       | Testing conventions          | Writing tests                              |
| [monorepo.md](docs/engineering/scaffolding/monorepo.md) | Monorepo layout              | Modifing containers, structure and tools   |
| [make.md](docs/engineering/scaffolding/make.md)         | Unify development commands   | Working on development flow common actions |
| [database-bootstrap.md](docs/engineering/infrastructure/database-bootstrap.md) | Shared Aurora roles and databases | Deploying an environment for the first time |
| [application-secrets.md](docs/engineering/infrastructure/application-secrets.md) | SSM secrets the API reads | Deploying an environment for the first time |
| [github-deploy.md](docs/engineering/infrastructure/github-deploy.md) | Deploy workflow, OIDC roles, GitHub environments | Changing the deploy workflow or deploying an environment for the first time |
| [quality.md](docs/engineering/quality/quality.md)       | Ensure code quality          | Tweaking code quality tools and hooks      |

## Claude Code setup

`make setup-claude` symlinks `.agents/skills` into `.claude/skills`
and links `CLAUDE.md` to this file.

## Ignore specs

- Treat `specs/` as an archive: read a spec, plan or task list only while running a Spec Kit command
  (which finds its feature through `.specify/feature.json`) or when the user names one.
  The others record past intent and may contradict the current code.
- Use `docs/decisions/`, `docs/rules/`, `docs/specs/` and the code as the source of truth.
