# Database bootstrap

Every project shares one Aurora cluster, deployed from `infrastructure/platform/`
([ADR-0016](../../decisions/ADR-0016-aws-serverless-deployment.md)).
CloudFormation cannot create PostgreSQL roles or databases,
so each project runs the steps below once, by hand, after deploying the platform and its own database stack.
The deployment never does it, and the [GitHub deploy workflow](github-deploy.md) does not either.

## What the platform provides

- The cluster, private and with no database of its own beyond `postgres`, owned by the master user `platform_admin`.
- The `platform` VPC, and one fck-nat instance in it that doubles as the jump host.
- Parameters under `/platform/database/`: `endpoint`, `security-group-id` and `master-secret-arn`.

## What this project's `social-bulletin-database` stack provides

- One Secrets Manager secret per environment, `social-bulletin/<env>/database`,
  holding the role name and a generated password.
- The `database-url` and `database-host` SSM parameters, which already point at those roles.
- A security group for the functions, admitted on the cluster's security group.

## One-off steps

The cluster is private, so open a tunnel through the NAT instance first (SSM port forwarding;
it needs the AWS CLI, the Session Manager plugin and `psql` on the host).
The cluster wakes from a pause in about 15 seconds.

```bash
make db-tunnel
```

It runs `scripts/db-tunnel/db-tunnel.sh`, which listens on `localhost:15432` (`DB_TUNNEL_PORT` changes it, `DB_TUNNEL_PROFILE` picks the AWS profile).
Leave that running, and in another terminal connect to `localhost:15432` instead of the cluster host:

```bash
export AWS_REGION=eu-west-1
MASTER_ARN=$(aws ssm get-parameter --name /platform/database/master-secret-arn --query Parameter.Value --output text)
MASTER_PASSWORD=$(aws secretsmanager get-secret-value --secret-id "$MASTER_ARN" \
  --query SecretString --output text | python3 -c 'import json,sys; print(json.load(sys.stdin)["password"])')
password() {
  aws secretsmanager get-secret-value --secret-id "social-bulletin/$1/database" \
    --query SecretString --output text | python3 -c 'import json,sys; print(json.load(sys.stdin)["password"])'
}

PGPASSWORD="$MASTER_PASSWORD" psql "host=localhost port=15432 user=platform_admin dbname=postgres sslmode=require" \
  -v live_password="$(password live)" -v preview_password="$(password preview)" <<'SQL'
CREATE ROLE bulletin_live LOGIN PASSWORD :'live_password';
CREATE ROLE bulletin_preview LOGIN PASSWORD :'preview_password';

-- PostgreSQL 16+ lets only a member of a role create a database it owns.
GRANT bulletin_live TO platform_admin;
GRANT bulletin_preview TO platform_admin;

CREATE DATABASE bulletin_live OWNER bulletin_live;
CREATE DATABASE bulletin_preview OWNER bulletin_preview;

-- Each role reaches only its own database.
REVOKE CONNECT ON DATABASE bulletin_live FROM PUBLIC;
REVOKE CONNECT ON DATABASE bulletin_preview FROM PUBLIC;
GRANT CONNECT ON DATABASE bulletin_live TO bulletin_live;
GRANT CONNECT ON DATABASE bulletin_preview TO bulletin_preview;

-- The membership was only needed to create the databases.
REVOKE bulletin_live FROM platform_admin;
REVOKE bulletin_preview FROM platform_admin;
SQL
```

PostGIS is the one extension the migrations need, and RDS only lets `rds_superuser` create it,
so create it per database as the master user, before the first migration
(`CREATE EXTENSION IF NOT EXISTS` in the migration is then a no-op).
The roles revoked `CONNECT` from everyone else, so the master user grants itself access for the duration:

```sql
-- On the `postgres` database, as platform_admin:
GRANT CONNECT ON DATABASE bulletin_live TO platform_admin;
GRANT CONNECT ON DATABASE bulletin_preview TO platform_admin;

-- Then, connected to bulletin_live and again to bulletin_preview:
CREATE EXTENSION IF NOT EXISTS postgis WITH SCHEMA public;

-- Back on `postgres`:
REVOKE CONNECT ON DATABASE bulletin_live FROM platform_admin;
REVOKE CONNECT ON DATABASE bulletin_preview FROM platform_admin;
```

Then run the migrations for each environment through its console Lambda.

A new project repeats the second block with its own roles and databases;
it reads the same `/platform/database/` parameters and shares the tunnel.

## Afterwards

- Keep the master secret for administration only; no application reads it.
- Rotating an environment's password means updating its secret and redeploying the database stack,
  then running `ALTER ROLE <role> PASSWORD ...` with the new value.
- Deleting the cluster is blocked by its `RETAIN` policy; remove it by hand if you ever mean to.
