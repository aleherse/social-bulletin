# Documentation / Architecture

## documentation-architecture-0001: Structural changes update the C4 model

**WHEN** a change adds, removes or renames an app, container, queue, database, data store or external system,
or changes how two of them talk (protocol or direction),
or adds, removes or reshapes the infrastructure an environment runs on (a CDK stack or resource, a Compose service)

**THEN** update `apps/docs/sources/architecture/c4_model.dsl`
(and `c4_aws_environment.dsl` for the deployment views of every AWS environment) in the same change —
each element with a description and a technology, each relationship with its protocol —
and run `make docs-c4-validate` (ADR-0027)

**Example:**

| Change                                   | Model update                                                                                                   |
|------------------------------------------|----------------------------------------------------------------------------------------------------------------|
| Add `docker/realtime` and AppSync Events | `realtime = container "Realtime channel" … "AWS AppSync Events"`, `api.realtimePublisher -> realtime "Publishes notifications to" "HTTPS, IAM-signed"` |
| Put the API Lambdas behind a NAT instance | `nat = infrastructureNode "NAT instance" … "fck-nat on EC2 t4g.nano"`, `apiFunction -> nat "Sends outbound traffic through" "VPC route"` in `c4_aws_environment.dsl` |
| `docker/map` starts querying Overpass    | `overpass = softwareSystem "Overpass API" … "External"`, `mapBuilder -> overpass "Queries outlying boundaries from" "HTTPS, Overpass QL"` |

## documentation-architecture-0002: Deployment relationships end on an instance

**WHEN** a change adds a relationship to a deployment environment in the C4 model

**THEN** end it on a `containerInstance` or an `infrastructureNode` without children,
never on a `deploymentNode` that contains other nodes or instances:
the static viewer's automatic layout fails on such an arrow and draws the whole view empty,
while `make docs-c4-validate` still passes (ADR-0027)

**Example:**

| Instead of                                              | Write                                                                       |
|---------------------------------------------------------|-----------------------------------------------------------------------------|
| `github.deployWorkflow -> aws.euWest1.vpc.privateSubnets.consoleFunction "Runs the migrations through"` | `github.deployWorkflow -> aws.euWest1.vpc.privateSubnets.consoleFunction.api "Runs the migrations through" "AWS Lambda invoke"` in `c4_aws_environment.dsl` |
