#!/usr/bin/env bash
# Tunnel a local port to the shared platform database through the NAT instance (SSM port forwarding).
#
# Host-side by design: it needs the developer's AWS credentials and the Session Manager plugin,
# which the containers do not carry. Runs in the foreground; Ctrl-C closes the tunnel.
#
#   DB_TUNNEL_PROFILE  AWS profile to use (default: deployer). Its own variable, because an
#                      inherited AWS_PROFILE is usually another account's.
#   DB_TUNNEL_PORT     Local port to listen on (default: 15432, clear of the dev Postgres on 5432).
set -euo pipefail

profile=${DB_TUNNEL_PROFILE:-deployer}
port=${DB_TUNNEL_PORT:-15432}

command -v aws >/dev/null || { echo "The AWS CLI is required." >&2; exit 1; }
command -v session-manager-plugin >/dev/null || { echo "The Session Manager plugin is required." >&2; exit 1; }

export AWS_PROFILE=$profile AWS_REGION=eu-west-1

nat=$(aws ec2 describe-instances \
  --filters 'Name=tag:Name,Values=platform-nat' 'Name=instance-state-name,Values=running' \
  --query 'Reservations[0].Instances[0].InstanceId' --output text)
host=$(aws ssm get-parameter --name /platform/database/endpoint --query Parameter.Value --output text)

if [ -z "$nat" ] || [ "$nat" = None ]; then
  echo "No running platform-nat instance found." >&2
  exit 1
fi

echo "Tunnelling localhost:$port to the platform database through $nat; Ctrl-C closes it."
exec aws ssm start-session --target "$nat" --document-name AWS-StartPortForwardingSessionToRemoteHost \
  --parameters "host=$host,portNumber=5432,localPortNumber=$port"
