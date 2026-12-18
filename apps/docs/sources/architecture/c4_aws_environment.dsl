// One AWS deployment environment of Social Bulletin (ADR-0016), included by c4_model.dsl
// once per environment, with ENVIRONMENT and HOST_PREFIX set before the include,
// so the environments cannot drift apart in the model.
// It mirrors infrastructure/app (the social-bulletin-ENVIRONMENT-* stacks)
// and the shared network and cluster from infrastructure/platform.

// The API container runs twice from one package: the HTTP function serves requests, the console function runs tasks.
// Arrows end on the instances, never on a node that contains them (documentation-architecture-0002).
// Groups keep each one's relationships to what it really talks to.
http = deploymentGroup "HTTP requests"
tasks = deploymentGroup "Console tasks"

memberBrowser = deploymentNode "Member's browser" "Runs the single-page frontend." "Web browser" {
    web = containerInstance bulletin.web http
}

github = deploymentNode "GitHub Actions" "Runs in the ${ENVIRONMENT} GitHub environment and reaches AWS through its OIDC deploy role, never long-lived keys." "ubuntu-latest runner" {
    deployWorkflow = infrastructureNode "Deploy workflow" "After make ci passes on a push to ${ENVIRONMENT}, builds the bundle and the warmed API package, deploys the social-bulletin-${ENVIRONMENT}-* stacks with CDK, then runs the migrations." "GitHub Actions, AWS CDK (.github/workflows/deploy.yml)"
    mapDataWorkflow = infrastructureNode "Map-data workflow" "Run by hand: builds the places file, uploads it and starts the import." "GitHub Actions (.github/workflows/map-data.yml)"
    mapBuilder = containerInstance bulletin.mapBuilder tasks
}

tileServers = deploymentNode "OpenStreetMap tile servers" "Public tile service under OpenStreetMap's usage policy (ADR-0024)." "OpenStreetMap Foundation" {
    osmTiles = softwareSystemInstance osmTiles http
}
geofabrikServers = deploymentNode "Geofabrik download server" "Daily OpenStreetMap extracts." "Geofabrik GmbH" {
    geofabrik = softwareSystemInstance geofabrik tasks
}
overpassServers = deploymentNode "Overpass API servers" "Public Overpass instance." "overpass-api.de" {
    overpass = softwareSystemInstance overpass tasks
}

aws = deploymentNode "Amazon Web Services" "One account; both regions are CDK-bootstrapped." "AWS account" {
    route53 = infrastructureNode "Hosted zone" "aleherse.com: aliases ${HOST_PREFIX}app, ${HOST_PREFIX}api and ${HOST_PREFIX}realtime.social.aleherse.com, shared by both environments." "Amazon Route 53"

    usEast1 = deploymentNode "us-east-1" "Only the certificates live here (social-bulletin-${ENVIRONMENT}-certificates)." "AWS region" {
        certificates = infrastructureNode "Certificates" "One DNS-validated certificate per hostname; CloudFront and AppSync custom domains accept them only from us-east-1." "AWS Certificate Manager"
    }

    euWest1 = deploymentNode "eu-west-1" "Every other stack of the environment." "AWS region" {
        frontDistribution = infrastructureNode "Frontend distribution" "Serves ${HOST_PREFIX}app.social.aleherse.com and answers unknown paths with index.html (social-bulletin-${ENVIRONMENT}-frontend)." "Amazon CloudFront"
        assetsBucket = infrastructureNode "Assets bucket" "Private bucket holding the compiled web bundle; replaced on every deploy." "Amazon S3"
        mapDataBucket = deploymentNode "Map-data bucket" "Private bucket the map-data workflow writes; CloudFront does not serve it." "Amazon S3" {
            mapData = containerInstance bulletin.mapData tasks
        }

        apiDistribution = infrastructureNode "API distribution" "Serves ${HOST_PREFIX}api.social.aleherse.com without caching and adds the X-Origin-Verify secret to every request (social-bulletin-${ENVIRONMENT}-api)." "Amazon CloudFront"
        secrets = infrastructureNode "Deploy-time secrets" "The origin-verify secret and the database role's password; CloudFormation resolves them into the distribution, the functions and the database-url parameter when it deploys." "AWS Secrets Manager"

        appsync = deploymentNode "Realtime API" "${HOST_PREFIX}realtime.social.aleherse.com, channel namespace users; Lambda auth to connect and subscribe, IAM to publish (social-bulletin-${ENVIRONMENT}-realtime)." "AWS AppSync Events" {
            realtime = containerInstance bulletin.realtime http,tasks
        }
        authorizerFunction = deploymentNode "Authorizer function" "128 MB, 5 s timeout; its decisions are never cached." "AWS Lambda, Node.js 22" {
            authorizer = containerInstance bulletin.authorizer http,tasks
        }
        parameters = deploymentNode "Parameter Store" "The /social-bulletin/${ENVIRONMENT}/ paths the functions read, and the /platform/database/ paths the deploy looks up." "AWS Systems Manager" {
            parameterStore = softwareSystemInstance parameterStore http,tasks
        }

        vpc = deploymentNode "Platform VPC" "Shared by every project and both environments, across two availability zones (platform-database stack, infrastructure/platform)." "Amazon VPC" {
            publicSubnets = deploymentNode "Public subnets" "" "VPC subnets" {
                nat = infrastructureNode "NAT instance" "The private subnets' only way out, and the jump host the database bootstrap tunnels through (platform-nat)." "fck-nat on EC2 t4g.nano"
            }
            privateSubnets = deploymentNode "Private subnets" "No public addresses; only this project's client security group reaches the cluster." "VPC subnets" {
                apiFunction = deploymentNode "API function" "1024 MB, 28 s timeout; its Function URL has no auth of its own, so the API refuses requests without X-Origin-Verify." "AWS Lambda, Bref PHP-FPM, PHP 8.5" {
                    api = containerInstance bulletin.api http
                }
                consoleFunction = deploymentNode "Console function" "1024 MB, 15 min timeout; runs the migrations and the places import." "AWS Lambda, Bref console, PHP 8.5" {
                    api = containerInstance bulletin.api tasks
                }
                aurora = deploymentNode "Platform cluster" "One Serverless v2 writer, 0 to 1 ACU, paused after 5 idle minutes, retained on deletion; shared by every project and both environments (platform-database)." "Amazon Aurora PostgreSQL 17" {
                    environmentDatabase = deploymentNode "bulletin_${ENVIRONMENT}" "This environment's own database, owned by the bulletin_${ENVIRONMENT} role, created once by hand." "PostgreSQL database" {
                        database = containerInstance bulletin.database http,tasks
                    }
                }
            }
        }
    }
}

memberBrowser.web -> aws.euWest1.frontDistribution "Loads the compiled bundle from" "HTTPS"
aws.route53 -> aws.euWest1.frontDistribution "Aliases the app hostname to" "DNS"
aws.route53 -> aws.euWest1.apiDistribution "Aliases the API hostname to" "DNS"
aws.route53 -> aws.euWest1.appsync.realtime "Points the realtime hostname at" "DNS, CNAME"
aws.euWest1.frontDistribution -> aws.euWest1.assetsBucket "Reads the bundle from" "HTTPS, origin access control"
aws.euWest1.apiDistribution -> aws.euWest1.vpc.privateSubnets.apiFunction.api "Forwards every request to the Function URL of" "HTTPS, X-Origin-Verify header"
aws.euWest1.frontDistribution -> aws.usEast1.certificates "Terminates TLS with" "Cross-region reference"
aws.euWest1.apiDistribution -> aws.usEast1.certificates "Terminates TLS with" "Cross-region reference"
aws.euWest1.appsync.realtime -> aws.usEast1.certificates "Terminates TLS with" "Cross-region reference"
aws.euWest1.apiDistribution -> aws.euWest1.secrets "Takes its origin header from" "CloudFormation dynamic reference"
aws.euWest1.vpc.privateSubnets.apiFunction.api -> aws.euWest1.secrets "Takes its origin secret from" "CloudFormation dynamic reference"
aws.euWest1.parameters.parameterStore -> aws.euWest1.secrets "Takes the database password from" "CloudFormation dynamic reference"
aws.euWest1.vpc.privateSubnets.apiFunction.api -> aws.euWest1.vpc.publicSubnets.nat "Sends outbound traffic through" "VPC route"
aws.euWest1.vpc.privateSubnets.consoleFunction.api -> aws.euWest1.vpc.publicSubnets.nat "Sends outbound traffic through" "VPC route"
github.deployWorkflow -> aws.euWest1.vpc.privateSubnets.consoleFunction.api "Runs the migrations through" "AWS Lambda invoke"
github.mapDataWorkflow -> github.mapBuilder "Runs make map-data with" "Docker Compose"
github.mapDataWorkflow -> aws.euWest1.vpc.privateSubnets.consoleFunction.api "Starts the places import through" "AWS Lambda invoke, presigned URL"
