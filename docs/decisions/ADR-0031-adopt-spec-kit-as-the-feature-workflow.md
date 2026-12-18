# ADR-0031: Adopt Spec Kit as the Feature Workflow

- Status: Accepted
- Date: 2026-12-18

## Context

Features are built mostly by coding agents.
Without a shared workflow, requirements stay in a chat, test planning is skipped,
and nothing checks the result against what was asked for.

[Spec Kit](https://github.com/github/spec-kit) provides that workflow as agent commands
(specify, plan, tasks, implement, converge), each of which loads a project constitution.
It overwrites its own templates and commands on upgrade; from 1.5.1, presets carry a project's changes across upgrades.

## Decision

Every change to user-visible behaviour SHALL go through Spec Kit, from `/speckit-specify` to `/speckit-converge`,
until converge finds nothing left to build.
Fixes, refactors, tooling and infrastructure need no spec; their structural decisions go in ADRs.

- `.specify/memory/constitution.md` SHALL hold the project's non-negotiable principles; it outranks other guidance.
- The project's changes to Spec Kit SHALL live only in the preset `.specify/presets-src/social-bulletin`,
  as section replacements and command addenda that refer to the constitution rather than restate it.
  Spec Kit's own files (`.specify/templates/`, `.claude/skills/speckit-*`) SHALL NOT be edited.
- `make speckit`, run by `make init`, SHALL install the preset into the git-ignored `.specify/presets/`.
  A preset change SHALL bump its `version`, and `/speckit-plan` stops when the installed copy is stale.
- `specify` SHALL run only from the pinned `docker/speckit` image ([ADR-0002](ADR-0002-adopt-docker-based-development.md)),
  and upgrades SHALL go through `scripts/speckit-upgrade`.
- No Spec Kit extension SHALL be installed.
  Branches come from Worktrunk ([ADR-0017](ADR-0017-adopt-worktrunk-for-parallel-branch-development.md)),
  and `/speckit-specify` stops on the default branch; commits go through the `commit-changes` skill.
- Each feature SHALL have one folder, `specs/NNN-short-name/`, whose spec `**Status**` is
  Draft, In Progress, Implemented, `Superseded by NNN-name` or Abandoned.
  Spec Kit commands find it through the git-ignored `.specify/feature.json`.
- Agents SHALL read `specs/` only while running a Spec Kit command or when the user names a spec.
  A merged spec is history and is never updated; a new feature supersedes it.

## Consequences

- Every user-visible feature arrives with a spec, a plan and tests for each layer it touches, checked by converge.
- An upgrade is one script run plus a review of upstream changes to `plan-template`, whose section the preset replaces.
- Each clone and worktree needs `make speckit`, and again after a pull that changes the preset.
- Creating the feature branch is a manual step before `/speckit-specify`.
- `.specify/feature.json` does not travel with the branch:
  a new clone or worktree of a feature in progress needs `SPECIFY_FEATURE_DIRECTORY=specs/NNN-name`.
- `specs/` grows by one folder per feature and goes stale, so it never describes the current system.
