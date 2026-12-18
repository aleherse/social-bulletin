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
- Every element SHALL have a description and a technology,
  and every relationship SHALL name its protocol.
- Its views SHALL be System Context, Container, and one Component view per container modelled at component level,
  each with `autoLayout`, so nobody maintains coordinates.
- Tooling SHALL be the `structurizr/structurizr` image, pinned to `2026.10.26-noble`,
  run as the `structurizr` Compose service (profile `tools`, like `map`),
  so it follows ADR-0002 and ADR-0003 and runs inside the gate's isolated project.
  Only its free `validate` and `export` commands SHALL run;
  `server`, which needs a paid licence, and the hosted service SHALL NOT be used.
  `latest` and the Alpine tags SHALL NOT be used:
  the hardened Alpine image fails with "data directory not writable".
- `make docs-c4-validate` SHALL validate the workspace,
  and SHALL run in the gate's `cheap` stage as one of `LINT_CHECKS`.
- `make docs-c4-export` SHALL render the workspace as Structurizr's static site
  at `/architecture/` of the documentation site.
- A change that adds or removes a container, a queue, a database, a data store or an external system
  SHALL update `c4_model.dsl` in the same change (`documentation-architecture-0001`).

## Consequences

- One reviewed file describes the structure, and `make ci` rejects a workspace that does not parse.
- Nothing checks that the model matches the code.
  It drifts unless the rule above is followed,
  so reviewers check the rule on any change to the deployable units, the infrastructure, the local services or the outbound calls.
- The diagrams render only on the documentation site, not on GitHub, since no export is committed.
  Committing a Mermaid export (`export -format mermaid`) remains possible if GitHub rendering is wanted;
  PNG or SVG would need the `-playwright` image.
- `!adrs` is not used: its importers (adrtools, MADR, log4brains) expect `NNNN-title.md` filenames,
  and this repository's `ADR-NNNN-title.md` would need a custom Java importer.
  Elements cite their ADRs in their descriptions instead.
- The image comes from Docker Hub, unlike the base images pulled from ECR Public,
  so `make ci` makes one anonymous Docker Hub pull per run when it is not cached.
- Upgrading Structurizr means changing the tag in `docker-compose.yml` and checking `make docs-build` still renders.
- A Deployment view mirroring the infrastructure of each environment is left for a later change;
  the Structurizr MCP server for agents may be tried then.
