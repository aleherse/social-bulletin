import assert from 'node:assert/strict';
import { before, describe, it } from 'node:test';

import * as cdk from 'aws-cdk-lib';
import { Match, Template } from 'aws-cdk-lib/assertions';

import { GithubDeployStack } from '../lib/github-deploy-stack';

const account = '123456789012';

type Statement = { Action: string | string[]; Resource: unknown };

describe('GithubDeployStack', () => {
  let template: Template;

  before(() => {
    const app = new cdk.App();
    const stack = new GithubDeployStack(app, 'github', { env: { account, region: 'eu-west-1' } });
    template = Template.fromStack(stack);
  });

  const roleLogicalId = (name: string): string => {
    const roles = template.findResources('AWS::IAM::Role', { Properties: { RoleName: name } });
    const ids = Object.keys(roles);
    assert.equal(ids.length, 1, `expected one role named ${name}`);

    return ids[0];
  };

  const statementsOf = (roleName: string): Statement[] => {
    const roleId = roleLogicalId(roleName);
    const policies = template.findResources('AWS::IAM::Policy');

    return Object.values(policies)
      .filter((policy) => JSON.stringify(policy.Properties.Roles).includes(roleId))
      .flatMap((policy) => policy.Properties.PolicyDocument.Statement as Statement[]);
  };

  for (const environment of ['live', 'preview'] as const) {
    it(`lets only the ${environment} GitHub environment assume the ${environment} role`, () => {
      template.hasResourceProperties('AWS::IAM::Role', {
        RoleName: `social-bulletin-github-deploy-${environment}`,
        AssumeRolePolicyDocument: {
          Statement: [
            Match.objectLike({
              Action: 'sts:AssumeRoleWithWebIdentity',
              Condition: {
                StringEquals: {
                  'token.actions.githubusercontent.com:aud': 'sts.amazonaws.com',
                  'token.actions.githubusercontent.com:sub': `repo:aleherse/social-bulletin:environment:${environment}`,
                },
              },
            }),
          ],
        },
      });
    });
  }

  it('lets the role assume the CDK bootstrap roles in both regions, lookups included', () => {
    const assumed = JSON.stringify(
      statementsOf('social-bulletin-github-deploy-preview').filter((statement) => statement.Action === 'sts:AssumeRole'),
    );

    for (const region of ['eu-west-1', 'us-east-1']) {
      for (const role of ['deploy', 'file-publishing', 'lookup']) {
        assert.ok(
          assumed.includes(`:role/cdk-hnb659fds-${role}-role-${account}-${region}`),
          `missing ${role} role in ${region}`,
        );
      }
    }
  });

  it('grants the preview role nothing that names a live resource', () => {
    const statements = JSON.stringify(statementsOf('social-bulletin-github-deploy-preview'));

    assert.ok(statements.includes('social-bulletin-preview-'));
    assert.ok(!statements.includes('social-bulletin-live'));
  });

  it('lets the role read stack outputs, run console commands and publish map data', () => {
    const actions = statementsOf('social-bulletin-github-deploy-preview').flatMap((statement) => statement.Action);

    for (const action of ['cloudformation:DescribeStacks', 'lambda:InvokeFunction', 's3:PutObject', 's3:GetObject']) {
      assert.ok(actions.includes(action), `missing ${action}`);
    }
  });
});
