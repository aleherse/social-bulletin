// The deployment views of one AWS environment (ADR-0027), included by c4_model.dsl
// once per environment, with ENVIRONMENT and VIEW_PREFIX set before the include.
// Each environment is split in two, since one view of all of it is too dense to read;
// the nodes around each instance come with it.

deployment bulletin ${ENVIRONMENT} "${VIEW_PREFIX}RequestPath" "${VIEW_PREFIX}, what a member's request touches: DNS, CloudFront and TLS, the API function, realtime and the database (ADR-0016)." {
    include ${ENVIRONMENT}.memberBrowser.web ${ENVIRONMENT}.tileServers.osmTiles
    include ${ENVIRONMENT}.aws.route53 ${ENVIRONMENT}.aws.usEast1.certificates
    include ${ENVIRONMENT}.aws.euWest1.frontDistribution ${ENVIRONMENT}.aws.euWest1.assetsBucket ${ENVIRONMENT}.aws.euWest1.apiDistribution
    include ${ENVIRONMENT}.aws.euWest1.vpc.privateSubnets.apiFunction.api
    include ${ENVIRONMENT}.aws.euWest1.appsync.realtime ${ENVIRONMENT}.aws.euWest1.authorizerFunction.authorizer
    include ${ENVIRONMENT}.aws.euWest1.vpc.privateSubnets.aurora.environmentDatabase.database
    autoLayout lr
}

deployment bulletin ${ENVIRONMENT} "${VIEW_PREFIX}Operations" "${VIEW_PREFIX}, how it is deployed, configured and fed: the workflows, the console function, map data, secrets and the network's way out (ADR-0016, ADR-0024)." {
    include ${ENVIRONMENT}.github.deployWorkflow ${ENVIRONMENT}.github.mapDataWorkflow ${ENVIRONMENT}.github.mapBuilder
    include ${ENVIRONMENT}.geofabrikServers.geofabrik ${ENVIRONMENT}.overpassServers.overpass
    include ${ENVIRONMENT}.aws.euWest1.mapDataBucket.mapData
    include ${ENVIRONMENT}.aws.euWest1.vpc.privateSubnets.consoleFunction.api ${ENVIRONMENT}.aws.euWest1.vpc.privateSubnets.apiFunction.api
    include ${ENVIRONMENT}.aws.euWest1.vpc.privateSubnets.aurora.environmentDatabase.database ${ENVIRONMENT}.aws.euWest1.vpc.publicSubnets.nat
    include ${ENVIRONMENT}.aws.euWest1.parameters.parameterStore ${ENVIRONMENT}.aws.euWest1.secrets ${ENVIRONMENT}.aws.euWest1.authorizerFunction.authorizer
    // The API function is here for its configuration; its request traffic belongs to the request path view.
    exclude "${ENVIRONMENT}.aws.euWest1.vpc.privateSubnets.apiFunction.api -> ${ENVIRONMENT}.aws.euWest1.vpc.privateSubnets.aurora.environmentDatabase.database"
    autoLayout lr
}
