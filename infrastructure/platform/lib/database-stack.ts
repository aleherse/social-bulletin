import * as cdk from 'aws-cdk-lib';
import * as autoscaling from 'aws-cdk-lib/aws-autoscaling';
import * as ec2 from 'aws-cdk-lib/aws-ec2';
import * as rds from 'aws-cdk-lib/aws-rds';
import * as ssm from 'aws-cdk-lib/aws-ssm';
import { FckNatInstanceProvider } from 'cdk-fck-nat';
import { Construct } from 'constructs';

import { DATABASE_INSTANCE_NAME, DATABASE_PORT, NAT_INSTANCE_NAME, parameterPath, VPC_NAME } from './platform';

const MASTER_USER = 'platform_admin';

/**
 * The network and the Aurora Serverless v2 PostgreSQL cluster that every
 * project shares: one writer, no reader, scaling to zero capacity when idle.
 * Each project gets its own databases and roles through the one-off bootstrap
 * in docs/engineering/infrastructure/database-bootstrap.md; this stack
 * creates none.
 *
 * The cluster is private. Projects reach it through a security group of their
 * own, and the bootstrap tunnels through the NAT instance. That one fck-nat
 * instance replaces a managed NAT gateway to keep the idle cost low.
 */
export class DatabaseStack extends cdk.Stack {
  constructor(scope: Construct, id: string, props: cdk.StackProps) {
    super(scope, id, props);

    const natProvider = new FckNatInstanceProvider({
      instanceType: ec2.InstanceType.of(ec2.InstanceClass.T4G, ec2.InstanceSize.NANO),
    });
    const vpc = new ec2.Vpc(this, 'Vpc', {
      vpcName: VPC_NAME,
      maxAzs: 2,
      natGateways: 1,
      natGatewayProvider: natProvider,
      subnetConfiguration: [
        { name: 'public', subnetType: ec2.SubnetType.PUBLIC },
        { name: 'private', subnetType: ec2.SubnetType.PRIVATE_WITH_EGRESS },
      ],
    });

    // The construct leaves the NAT instance's security group closed, so the private subnets'
    // internet traffic would be dropped without this rule.
    natProvider.connections.allowFrom(
      ec2.Peer.ipv4(vpc.vpcCidrBlock),
      ec2.Port.allTraffic(),
      'Private subnets send their internet traffic through the NAT instance',
    );

    // The NAT instance doubles as the bootstrap jump host, so it gets a name that is
    // easy to find; the group's tag overrides the launch template's own.
    for (const node of vpc.node.findAll()) {
      if (node instanceof autoscaling.CfnAutoScalingGroup) {
        cdk.Tags.of(node).add('Name', NAT_INSTANCE_NAME, { priority: 200 });
      }
    }

    const engine = rds.DatabaseClusterEngine.auroraPostgres({
      version: rds.AuroraPostgresEngineVersion.of('17.11', '17'),
    });
    const cluster = new rds.DatabaseCluster(this, 'Cluster', {
      engine,
      // ADR-0030: UTC is Aurora's default too; stating it keeps a console change from shifting every project's sessions.
      parameterGroup: new rds.ParameterGroup(this, 'ClusterParameters', {
        engine,
        description: 'Shared platform cluster: sessions run in UTC',
        parameters: { timezone: 'UTC' },
      }),
      writer: rds.ClusterInstance.serverlessV2('writer', {
        instanceIdentifier: DATABASE_INSTANCE_NAME,
        publiclyAccessible: false,
      }),
      port: DATABASE_PORT,
      serverlessV2MinCapacity: 0,
      serverlessV2AutoPauseDuration: cdk.Duration.minutes(5),
      serverlessV2MaxCapacity: 1,
      vpc,
      vpcSubnets: { subnetType: ec2.SubnetType.PRIVATE_WITH_EGRESS },
      credentials: rds.Credentials.fromGeneratedSecret(MASTER_USER),
      storageEncrypted: true,
      // The cluster holds every project's data, so it outlives the stack.
      removalPolicy: cdk.RemovalPolicy.RETAIN,
    });

    cluster.connections.allowDefaultPortFrom(natProvider, 'The bootstrap tunnels through the NAT instance');

    const secret = cluster.secret;
    if (secret === undefined) {
      throw new Error('The database cluster is expected to generate a credentials secret.');
    }

    const publish = (key: string, value: string): void => {
      new ssm.StringParameter(this, `Parameter-${key}`, { parameterName: parameterPath(key), stringValue: value });
    };
    publish('endpoint', cluster.clusterEndpoint.hostname);
    publish('security-group-id', cluster.connections.securityGroups[0].securityGroupId);
    publish('master-secret-arn', secret.secretArn);
  }
}
