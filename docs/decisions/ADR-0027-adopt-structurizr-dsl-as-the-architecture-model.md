# ADR-0027: Adopt Structurizr DSL As The Architecture Model

- Status: Accepted
- Date: 2026-12-13

## Context

A system's structure tends to be spread across decisions, local configuration, infrastructure code and application code.
When no single document says which parts exist and how they talk,
agents and people each rebuild that map, and rebuild it differently.
The model needs to live in the repository, be checked by `make ci` (ADR-0015),
and render on the local documentation site without a paid service.

## Decision

The C4 model SHALL be one Structurizr DSL workspace, `apps/docs/sources/architecture/c4_model.dsl`.

- It SHALL hold the people who use the system, the system itself, the external systems it depends on,
  its containers, and the components of each container whose internal structure matters.
  Every element SHALL have a description and a technology,
  and every relationship SHALL name its protocol.
- Its views SHALL be System Context, Container, one Component view per container modelled at component level,
  and Deployment views for local Docker Compose and for each AWS environment,
  split into the request path and the operations because one view of a whole environment is too dense to read.
  Every view SHALL use `autoLayout`, so nobody maintains coordinates.
- The AWS environment and its views SHALL each be written once and included per environment,
  so the environments cannot drift apart in the model.
  The environment SHALL mirror `infrastructure/app` and the shared network and cluster from `infrastructure/platform`.
- Tooling SHALL be the `structurizr/structurizr` image at a pinned tag, run as the `structurizr` Compose service,
  so it follows ADR-0002 and ADR-0003 and runs inside the gate's isolated project.
  Only its free `validate` and `export` commands SHALL run;
  `server`, which needs a paid licence, and the hosted service SHALL NOT be used.
- `make docs-c4-validate` SHALL validate the workspace as one of the gate's `LINT_CHECKS`,
  and `make docs-c4-export` SHALL render it at `/architecture/` of the documentation site.

## Consequences

- One reviewed file describes the structure, and `make ci` rejects a workspace that does not parse.
- Nothing checks that the model matches the code.
  It drifts unless `documentation-architecture-0001` is followed,
  so reviewers check it on any change to the deployable units, the infrastructure, the local services or the outbound calls.
- The diagrams render only on the documentation site, not on GitHub, since no export is committed.
  A Mermaid export (`export -format mermaid`) could be committed if GitHub rendering is wanted.
- `!adrs` is not used: its importers expect `NNNN-title.md` filenames, not `ADR-NNNN-title.md`,
  so elements cite their ADRs in their descriptions instead.
- The image comes from Docker Hub, unlike the base images pulled from ECR Public,
  so `make ci` makes one anonymous Docker Hub pull per run when it is not cached.
