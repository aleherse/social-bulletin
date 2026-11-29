import assert from 'node:assert/strict';
import { before, describe, it } from 'node:test';

import * as cdk from 'aws-cdk-lib';
import { Match, Template } from 'aws-cdk-lib/assertions';
import * as ec2 from 'aws-cdk-lib/aws-ec2';

import { ApiStack } from '../lib/api-stack';
import { CertificateStack } from '../lib/certificate-stack';
import { environments } from '../lib/environment';
import { RealtimeStack } from '../lib/realtime-stack';

const preview = environments.find((environment) => environment.name === 'preview')!;

const ORIGIN_HEADER = 'X-Origin-Verify';

describe('ApiStack', () => {
  let template: Template;

  before(() => {
    const app = new cdk.App({ context: { 'aws:cdk:disable-asset-staging': true } });
    const account = '123456789012';
    const env = { account, region: 'eu-west-1' };
    const certificates = new CertificateStack(app, 'certificates', {
      environment: preview,
      env: { account, region: 'us-east-1' },
      crossRegionReferences: true,
    });
    const realtime = new RealtimeStack(app, 'realtime', {
      environment: preview,
      env,
      certificate: certificates.realtime,
      crossRegionReferences: true,
    });
    const network = new cdk.Stack(app, 'network', { env });
    const vpc = new ec2.Vpc(network, 'Vpc');
    const stack = new ApiStack(app, 'api', {
      environment: preview,
      env,
      certificate: certificates.api,
      realtimeApi: realtime.api,
      vpc,
      databaseClientSecurityGroup: new ec2.SecurityGroup(network, 'Clients', { vpc }),
      crossRegionReferences: true,
    });
    template = Template.fromStack(stack);
  });

  it('leaves the Function URL open, because CloudFront cannot sign request bodies', () => {
    template.hasResourceProperties('AWS::Lambda::Url', { AuthType: 'NONE' });
    template.resourceCountIs('AWS::CloudFront::OriginAccessControl', 0);
  });

  it('has CloudFront send a secret header that only CloudFront and the function know', () => {
    const [distribution] = Object.values(template.findResources('AWS::CloudFront::Distribution'));
    const headers = distribution.Properties.DistributionConfig.Origins[0].OriginCustomHeaders;
    assert.equal(headers.length, 1);
    assert.equal(headers[0].HeaderName, ORIGIN_HEADER);

    template.hasResourceProperties('AWS::Lambda::Function', {
      Environment: { Variables: Match.objectLike({ ORIGIN_VERIFY_SECRET: headers[0].HeaderValue }) },
    });
  });

  it('generates that secret instead of taking it from the code', () => {
    template.hasResourceProperties('AWS::SecretsManager::Secret', {
      GenerateSecretString: Match.objectLike({ ExcludePunctuation: true }),
    });
  });
});
