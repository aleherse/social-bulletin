# ADR-0016: AWS serverless deployment

- Status: Accepted
- Date: 2026-06-12

## Context

The project needs repeatable cloud deployment for the frontend, API, database, realtime push, certificates, DNS,
and environment configuration.
Traffic is small and bursty, so the platform should cost close to nothing when idle
and need no servers to patch.

## Decision

### Environments and tooling

- Two separate environments SHALL exist, `live` and `preview`.
  They share one database cluster but never a database.
- AWS CDK SHALL be the deployment source of truth.
- Deployment SHALL be triggered from the GitHub deploy workflow on push to `live` or `preview`,
  without running the `make ci` gate ([ADR-0015](ADR-0015-adopt-make-ci-merge-gate.md)) again,
  since the pull request that brought the change already passed it,
  deploying the environment of the same name into the GitHub environment of the same name.
  Each GitHub environment SHALL accept deployments only from its own branch.
- The workflow SHALL reach AWS through GitHub OIDC, never long-lived keys,
  with one role per environment that trusts only its own GitHub environment.
  The roles live in the `social-bulletin-github` stack, which is deployed by hand and never by the workflow.
- A deploy role SHALL only assume the CDK bootstrap roles (deploy, file publishing and lookup, in both regions),
  read its environment's stack outputs, invoke its console Lambda and write its map-data bucket.
  CDK context lookups SHALL run in the workflow through the bootstrap lookup role,
  so this app's `cdk.context.json` is not committed.
- The platform (`infrastructure/platform/`) SHALL be deployed by hand and SHALL commit its `cdk.context.json`,
  so a later deploy keeps the NAT instance's image instead of replacing the instance with a newer one.
- Every stack SHALL deploy to `eu-west-1` (Ireland),
  except the ACM certificates, which CloudFront and the AppSync custom domain only accept from `us-east-1`.
  Those live in a per-environment `certificates` stack there, referenced across regions.
- CDK SHALL manage the Route53 aliases and ACM certificates for the environment hostnames.

### Frontend and map data

- The frontend SHALL live in a private S3 bucket behind CloudFront at `LIVE_FRONT_URL`.
- The place lookup's data file SHALL live in a separate private map-data S3 bucket.
  The manual map-data workflow uploads it, not the frontend deploy,
  and the console Lambda's import reads it through a presigned URL.
  CloudFront does not serve it
  ([ADR-0024](ADR-0024-use-openstreetmap-tiles-and-self-hosted-place-lookup.md)).

### API

- The API SHALL run as a Bref PHP-FPM Lambda behind CloudFront at `LIVE_API_URL`.
- The Function URL SHALL have no authentication of its own, and the API SHALL refuse every request that lacks the
  `X-Origin-Verify` header carrying a generated secret that only CloudFront and the API know,
  so the API is reachable only through CloudFront.
- Console commands SHALL run through a Bref console Lambda,
  so production migrations can be invoked after deploy.
- Both Lambdas SHALL be declared with the `@bref.sh/constructs` constructs,
  so the Bref layers and PHP version are upgraded through that package.
- The deploy workflow SHALL install production dependencies, then clear and warm the production cache
  (`cache:clear` and `cache:warmup`, both `--env=prod --no-debug`) before synth,
  because a warmed cache without debug is never rebuilt when sources change.
  The warmed `var/cache/prod` SHALL ship in the Lambda package,
  because the Lambda filesystem is read-only and the container cannot be compiled at runtime.

### Realtime

- Realtime push SHALL be an AWS AppSync Events API at `LIVE_REALTIME_URL`, in its own CDK stack
  ([ADR-0025](ADR-0025-adopt-appsync-events-and-asyncapi-for-realtime-push.md)).

### Database

- The database SHALL be one Aurora Serverless v2 cluster with one writer and no reader, using cost-optimised settings.
- The cluster, its VPC and the NAT instance SHALL belong to a shared platform, deployed from `infrastructure/platform/`
  as the `platform-database` stack, so several projects use one cluster instead of one each.
  The platform publishes how to reach it under `/platform/database/` in Parameter Store.
- The cluster SHALL be shared by both environments,
  each with its own PostgreSQL database (`bulletin_live`, `bulletin_preview`).
- It SHALL scale to zero capacity after five idle minutes,
  so the first request after a pause waits for it to resume.
- It SHALL be retained on deletion.
  This project's own `social-bulletin-database` stack holds only its secrets, parameters and security group,
  and needs the platform deployed first.
- The cluster SHALL be private: it sits in private subnets with no public address,
  and only each project's own Lambda security group may reach it.
- Both Lambdas SHALL run in the same VPC's private subnets.
  One fck-nat instance (`t4g.nano`) SHALL give them outbound access to Parameter Store and AppSync,
  instead of a managed NAT gateway, to keep the idle cost to a few dollars a month.
- Each environment SHALL connect as its own PostgreSQL role that owns only its own database.
  The roles and the `preview` database are created once by hand with the master credentials, never by the deployment
  (`docs/engineering/infrastructure/database-bootstrap.md`).

### Configuration and secrets

- Configuration and secrets SHALL use AWS Systems Manager Parameter Store under environment-scoped paths.
- Secrets SHALL reach the functions as `bref-ssm:<path>` environment variables,
  which the Bref secrets loader resolves with `ssm:GetParameters` when the function starts.
  CDK stores only the paths, never the values.
  The JWT key pair is passed as key text, not as packaged files
  (`docs/engineering/infrastructure/application-secrets.md`).

## Consequences

- Both `eu-west-1` and `us-east-1` must be CDK-bootstrapped.
- The bootstrap deploy role can deploy any stack in the account,
  so the per-environment roles decide who may start a deploy, not what CloudFormation may change:
  the GitHub environments' branch rules are what keep a `preview` push from reaching `live`.
- The shared `social-bulletin-database` stack deploys as a dependency of either environment's stacks,
  so it is updated by whichever environment deploys first after it changes.
- Every deploy also looks up the VPC, the platform's parameters and the hosted zone,
  so the platform must be deployed before the first run of either environment.
- The deploy workflow fails when the migrations fail,
  after the stacks are already updated; the previous code is not restored.
- Frontend assets are served from S3 through CloudFront.
- Map tiles come from OpenStreetMap's tile servers
  ([ADR-0024](ADR-0024-use-openstreetmap-tiles-and-self-hosted-place-lookup.md));
  only the places file lives in AWS.
- The API runs on Bref PHP-FPM Lambda through CloudFront.
  Its Function URL is public, so the shared secret is the only barrier to calling it directly:
  it lives in Secrets Manager, is resolved by CloudFormation into the CloudFront header and the Lambda environment,
  and is therefore readable by anyone who can read the function's configuration.
  Rotating it means redeploying the stack.
- Production console tasks run through a Bref console Lambda.
- The package must contain the warmed production cache,
  so the deploy workflow's warm-up step is mandatory and every code or configuration change needs a fresh build.
- The NAT instance is a single point of failure for outbound access:
  while it is replaced, the functions cannot read Parameter Store on a cold start.
  Move to a managed NAT gateway if that becomes unacceptable.
- The one-off bootstrap reaches the private cluster by SSM port forwarding through the NAT instance.
- Aurora Serverless v2 provides managed relational storage.
  A paused cluster adds roughly 15 seconds to the first request after a quiet spell.
- Parameter Store values are resolved once per cold start,
  so a changed parameter takes effect only on the next cold start or deploy.
- `live` and `preview` must stay isolated, except for the shared cluster:
  each environment's role can reach only its own database,
  and only the one-off bootstrap uses the master credentials.
- AWS infrastructure, IAM, migrations, and cost settings need ongoing maintenance.
