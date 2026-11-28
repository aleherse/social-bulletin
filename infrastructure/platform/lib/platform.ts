export const PLATFORM_SLUG = 'platform';

export const REGION = 'eu-west-1';

/** The shared VPC's `Name` tag, which projects look it up by. */
export const VPC_NAME = 'platform';

/** The NAT instance's `Name` tag; the bootstrap finds the jump host by it. */
export const NAT_INSTANCE_NAME = 'platform-nat';

/** The shared Aurora instance's identifier. */
export const DATABASE_INSTANCE_NAME = 'platform-database';

/** Aurora PostgreSQL's default port, which projects use without reading it back. */
export const DATABASE_PORT = 5432;

/**
 * The contract with the projects: they read these Parameter Store values
 * instead of importing CloudFormation exports, so this stack stays free to change.
 */
export function parameterPath(key: string): string {
  return `/${PLATFORM_SLUG}/database/${key}`;
}
