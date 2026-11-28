import * as cdk from 'aws-cdk-lib';
import * as ec2 from 'aws-cdk-lib/aws-ec2';
import * as secretsmanager from 'aws-cdk-lib/aws-secretsmanager';
import * as ssm from 'aws-cdk-lib/aws-ssm';
import { Construct } from 'constructs';

import { environments, parameterPath, PLATFORM_DATABASE_PORT, platformParameterPath, PLATFORM_VPC_NAME, PROJECT_SLUG } from './environment';

const databaseName = (environment: string): string => `bulletin_${environment}`;

// Each environment connects as its own role, which owns only its own database.
const roleName = databaseName;

/**
 * ADR-0016: this project's share of the platform's Aurora Serverless v2
 * cluster (`infrastructure/platform/`), which every project and both environments use, each
 * with its own PostgreSQL database (`bulletin_<env>`). The cluster scales to
 * zero capacity (auto-pause) when idle, so the first request after a quiet
 * spell waits for it to resume. Connection details are published to
 * Parameter Store under each environment-scoped path.
 *
 * Each environment connects as its own PostgreSQL role, whose generated
 * password lives in Secrets Manager. CloudFormation cannot create roles or
 * databases, so the one-off bootstrap that does is documented in
 * docs/engineering/infrastructure/database-bootstrap.md.
 *
 * The cluster is private: the functions reach it through `clientSecurityGroup`,
 * which this stack admits on the cluster's security group.
 */
export class DatabaseStack extends cdk.Stack {
  /** The platform's network, which the API functions join. */
  public readonly vpc: ec2.IVpc;

  /** Attach to a function so it may reach the cluster; the cluster admits nothing else of ours. */
  public readonly clientSecurityGroup: ec2.ISecurityGroup;

  constructor(scope: Construct, id: string, props: cdk.StackProps) {
    super(scope, id, props);

    const vpc = ec2.Vpc.fromLookup(this, 'Vpc', { vpcName: PLATFORM_VPC_NAME });
    this.vpc = vpc;

    const clientSecurityGroup = new ec2.SecurityGroup(this, 'ClientSecurityGroup', {
      vpc,
      description: `${PROJECT_SLUG} functions that connect to the platform database`,
    });
    this.clientSecurityGroup = clientSecurityGroup;

    const lookup = (key: string): string =>
      ssm.StringParameter.valueFromLookup(this, platformParameterPath(key));

    new ec2.CfnSecurityGroupIngress(this, 'ClusterIngress', {
      groupId: lookup('security-group-id'),
      sourceSecurityGroupId: clientSecurityGroup.securityGroupId,
      ipProtocol: 'tcp',
      fromPort: PLATFORM_DATABASE_PORT,
      toPort: PLATFORM_DATABASE_PORT,
      description: `${PROJECT_SLUG} functions connect from inside the VPC`,
    });

    const host = lookup('endpoint');

    // ADR-0016: the application reads its configuration from Parameter Store.
    // CloudFormation resolves the Secrets Manager reference at deploy time.
    for (const environment of environments) {
      const name = databaseName(environment.name);
      const role = roleName(environment.name);

      const credentials = new secretsmanager.Secret(this, `DatabaseSecret-${environment.name}`, {
        secretName: `${PROJECT_SLUG}/${environment.name}/database`,
        generateSecretString: {
          secretStringTemplate: JSON.stringify({ username: role, database: name }),
          generateStringKey: 'password',
          passwordLength: 32,
          excludePunctuation: true,
        },
      });

      new ssm.StringParameter(this, `DatabaseUrlParameter-${environment.name}`, {
        parameterName: parameterPath(environment, 'database-url'),
        stringValue: `postgresql://${role}:${credentials.secretValueFromJson('password').unsafeUnwrap()}@${host}:${PLATFORM_DATABASE_PORT}/${name}?serverVersion=17&charset=utf8`,
      });

      new ssm.StringParameter(this, `DatabaseHostParameter-${environment.name}`, {
        parameterName: parameterPath(environment, 'database-host'),
        stringValue: host,
      });
    }
  }
}
