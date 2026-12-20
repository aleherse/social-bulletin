# GitHub deploy

`.github/workflows/deploy.yml` deploys an environment on every push to its branch, `preview` or `live`,
without running the gate:
the CI workflow (`ci.yml`) already ran `make ci` on the pull request that brought the change
([ADR-0015](../../decisions/ADR-0015-adopt-make-ci-merge-gate.md),
[ADR-0016](../../decisions/ADR-0016-aws-serverless-deployment.md)).
Neither branch is protected, so a direct push deploys a change no gate has checked.
Running the deploy workflow by hand (`workflow_dispatch`) redeploys the branch it is started from,
and does nothing on any other branch.

## What a run does

1. Builds `apps/web` with the environment's `VITE_API_URL`.
2. Packages `apps/api` for Bref: `composer install --no-dev --optimize-autoloader`,
   then `cache:clear` and `cache:warmup` with `--env=prod --no-debug`.
3. Runs `npx cdk deploy 'social-bulletin-<env>-*' --require-approval never` in `infrastructure/app`.
   The shared `social-bulletin-database` stack deploys with them as a dependency.
4. Runs `doctrine:migrations:migrate` through the console Lambda,
   and fails the run when the invoke reports a function error.

Runs for one environment never overlap; a second push waits for the first deploy to finish.

## What it does not do

The workflow never deploys the platform (`infrastructure/platform/`),
never runs the [database bootstrap](database-bootstrap.md),
and never creates the [application secrets](application-secrets.md).
Each environment needs all three, by hand, before its first run.

## One-off setup

### 1. The GitHub OIDC provider

The account's provider for `token.actions.githubusercontent.com` already backs the CI role.
Check it with an IAM-capable profile, and create it only if it is missing:

```bash
aws iam list-open-id-connect-providers
aws iam create-open-id-connect-provider \
  --url https://token.actions.githubusercontent.com \
  --client-id-list sts.amazonaws.com
```

### 2. The deploy roles

The `social-bulletin-github` stack holds one role per environment,
`social-bulletin-github-deploy-<env>`, each trusting only the GitHub environment of the same name.
The workflow never deploys this stack, so deploy it by hand, and again after it changes:

```bash
cd infrastructure/app
AWS_PROFILE=deployer AWS_REGION=eu-west-1 npx cdk deploy social-bulletin-github
```

### 3. The GitHub environments

In the repository settings, under **Environments**, for both `preview` and `live`:

- **Deployment branches and tags**: *Selected branches and tags*, only the branch of the same name.
  The role trusts the environment, not the branch,
  so this rule is what stops another branch from deploying with it.
- **Environment variable** `AWS_DEPLOY_ROLE_ARN`:
  `arn:aws:iam::330944269058:role/social-bulletin-github-deploy-<env>`.

The map-data workflow uses the same environments and variable.

## Deploying

```bash
git push origin <branch>:preview
```

The `preview` branch only follows what you push to it;
add `--force` when the branch you push does not descend from it.

## Rerunning the migrations

```bash
export AWS_REGION=eu-west-1 ENV=preview
FUNCTION_NAME=$(aws cloudformation describe-stacks --stack-name "social-bulletin-$ENV-api" \
  --query "Stacks[0].Outputs[?OutputKey=='ConsoleFunctionName'].OutputValue" --output text)
aws lambda invoke --function-name "$FUNCTION_NAME" --cli-binary-format raw-in-base64-out \
  --payload '"doctrine:migrations:migrate --no-interaction"' /dev/stdout
```
