#!/usr/bin/env node
import * as cdk from 'aws-cdk-lib';

import { DatabaseStack } from '../lib/database-stack';
import { PLATFORM_SLUG, REGION } from '../lib/platform';

const app = new cdk.App();

cdk.Tags.of(app).add('project', PLATFORM_SLUG);

new DatabaseStack(app, `${PLATFORM_SLUG}-database`, {
  env: { account: process.env.CDK_DEFAULT_ACCOUNT, region: REGION },
});
