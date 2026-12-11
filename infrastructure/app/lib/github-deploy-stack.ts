import * as cdk from 'aws-cdk-lib';
import * as iam from 'aws-cdk-lib/aws-iam';
import { Construct } from 'constructs';

import { CDK_QUALIFIER, CERTIFICATE_REGION, environments, GITHUB_REPOSITORY, PROJECT_SLUG, REGION } from './environment';

const GITHUB_OIDC_HOST = 'token.actions.githubusercontent.com';

/**
 * ADR-0016: the roles the deploy workflow assumes through GitHub OIDC, one per
 * environment, each trusting only the GitHub environment of the same name.
 * The CDK bootstrap roles do the deploying and the lookups, so these roles
 * only reach them, plus what the workflows do after the deploy: read stack
 * outputs, run console commands and publish the map data.
 *
 * The account's GitHub OIDC provider already exists, so it is imported, not created.
 * This stack is deployed by hand: the workflow's stack patterns never match it,
 * so a deploy role cannot widen its own trust.
 */
export class GithubDeployStack extends cdk.Stack {
  constructor(scope: Construct, id: string, props: cdk.StackProps) {
    super(scope, id, props);

    const provider = iam.OpenIdConnectProvider.fromOpenIdConnectProviderArn(
      this,
      'GithubProvider',
      `arn:aws:iam::${this.account}:oidc-provider/${GITHUB_OIDC_HOST}`,
    );

    const bootstrapRoles = [REGION, CERTIFICATE_REGION].flatMap((region) =>
      ['deploy', 'file-publishing', 'lookup'].map(
        (role) => `arn:aws:iam::${this.account}:role/cdk-${CDK_QUALIFIER}-${role}-role-${this.account}-${region}`,
      ),
    );

    for (const environment of environments) {
      // CloudFormation truncates generated names, e.g. `social-bulletin-preview-ap-ConsoleFunction…`,
      // so the patterns match the environment prefix and the construct id, not the stack name.
      const prefix = `${PROJECT_SLUG}-${environment.name}-`;

      const role = new iam.Role(this, `DeployRole-${environment.name}`, {
        roleName: `${PROJECT_SLUG}-github-deploy-${environment.name}`,
        maxSessionDuration: cdk.Duration.hours(1),
        assumedBy: new iam.WebIdentityPrincipal(provider.openIdConnectProviderArn, {
          StringEquals: {
            [`${GITHUB_OIDC_HOST}:aud`]: 'sts.amazonaws.com',
            [`${GITHUB_OIDC_HOST}:sub`]: `repo:${GITHUB_REPOSITORY}:environment:${environment.name}`,
          },
        }),
      });

      role.addToPolicy(new iam.PolicyStatement({ actions: ['sts:AssumeRole'], resources: bootstrapRoles }));
      role.addToPolicy(
        new iam.PolicyStatement({
          actions: ['cloudformation:DescribeStacks'],
          resources: [`arn:aws:cloudformation:${REGION}:${this.account}:stack/${prefix}*/*`],
        }),
      );
      role.addToPolicy(
        new iam.PolicyStatement({
          actions: ['lambda:InvokeFunction'],
          resources: [`arn:aws:lambda:${REGION}:${this.account}:function:${prefix}*ConsoleFunction*`],
        }),
      );
      role.addToPolicy(
        new iam.PolicyStatement({
          actions: ['s3:PutObject', 's3:GetObject'],
          resources: [`arn:aws:s3:::${prefix}*mapdatabucket*/places/*`],
        }),
      );
    }
  }
}
