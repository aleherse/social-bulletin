workspace "Social Bulletin" "C4 model of Social Bulletin: the single source of truth for its structure (ADR-0027)." {

    !identifiers hierarchical

    model {
        member = person "Member" "Proposes movements and follows the communities and places they care about." "Person"
        developer = person "Developer" "Builds the system and reads the HTTP and realtime contracts." "Person"

        osmTiles = softwareSystem "OpenStreetMap tiles" "Public raster tile server that draws the basemap (ADR-0024)." "External"
        geofabrik = softwareSystem "Geofabrik" "OpenStreetMap extracts for Spain, downloaded to build the place data." "External"
        overpass = softwareSystem "Overpass API" "Answers the boundary query for Spain's outlying territories." "External"
        parameterStore = softwareSystem "AWS Systems Manager Parameter Store" "Holds each environment's configuration and secrets under scoped paths (ADR-0016)." "External"

        bulletin = softwareSystem "Social Bulletin" "Lets members propose local movements and keeps everyone looking at them up to date." {
            web = container "Web app" "Single-page frontend in Feature-Sliced Design, served as a compiled bundle (apps/web)." "React, Vite, TypeScript" "Browser"
            docs = container "Documentation site" "Static site rendering the OpenAPI, AsyncAPI, DBML and C4 documents and the requirements trace (apps/docs)." "Node build, Scalar, AsyncAPI React, @dbml/core and Mermaid, Structurizr static export, OpenFastTrace" "Browser"

            api = container "API" "JSON:API over HTTP for commands and queries; publishes realtime notifications (apps/api with packages/core)." "PHP, Symfony, Bref on AWS Lambda" {
                controllers = component "HTTP controllers" "Route each JSON:API request to a command or query, and map domain errors to status codes." "Symfony HttpKernel, apps/api/src/Controller and Http"
                security = component "Session security" "Issues and verifies the session JWT in the httpOnly token cookie, and checks CloudFront's origin header." "LexikJWTAuthenticationBundle, apps/api/src/Security"
                console = component "Console commands" "Run maintenance outside a request: migrations, the places import, the contract dumps." "Symfony Console, Bref console Lambda"
                buses = component "Message buses" "Dispatch commands, queries and domain events to their handlers, synchronously (ADR-0021)." "Symfony Messenger, apps/api/src/Messenger"
                realtimePublisher = component "Realtime publisher" "Publishes notifications to AppSync Events and issues the short-lived subscription tickets." "PHP, apps/api/src/Realtime"

                commandHandlers = component "Command handlers" "Change state through the aggregates, one aggregate per transaction." "PHP, packages/core/src/Application/*/Command"
                queryProviders = component "Queries and providers" "Answer queries with read models built straight from SQL; never touch a repository." "PHP, Doctrine DBAL, packages/core/src/Application/*/Query and Provider"
                eventHandlers = component "Event handlers" "Turn domain events into notifications on channels scoped per user and per community." "PHP, packages/core/src/Application/*/Event"
                domain = component "Domain model" "Aggregates, value objects, domain events and errors for movements, places and users." "PHP, packages/core/src/Domain"
                repositories = component "Repositories" "Load and save one aggregate each, and record its domain events." "PHP, Doctrine DBAL, packages/core/src/Domain/*/*Repository"
            }

            database = container "Database" "Application data and the OpenStreetMap place boundaries, in the bulletin schema." "PostgreSQL 17 with PostGIS; Aurora Serverless v2 when deployed" "Database"
            realtime = container "Realtime channel" "Pushes server events to subscribed browsers; never carries commands or queries (ADR-0025)." "AWS AppSync Events; docker/realtime stand-in locally"
            authorizer = container "Realtime authorizer" "Verifies subscription tickets and decides which channels a member may subscribe to." "Node.js on AWS Lambda (infrastructure/app/lambda/realtime-authorizer)"
            mapBuilder = container "Map data builder" "Builds places.geojsonl from OpenStreetMap and fails without Spain's outlying boundaries (docker/map)." "Shell, osmium-tool; make map-data or the map-data workflow"
            mapData = container "Map data store" "Holds the built places file the console import reads." "Amazon S3 private bucket; docker/map/places locally" "Storage"
        }

        member -> bulletin.web "Proposes and browses movements in" "HTTPS"
        member -> osmTiles "Loads basemap tiles from" "HTTPS"
        developer -> bulletin.docs "Reads the contracts, schema and architecture in" "HTTPS"

        bulletin.web -> bulletin.api.controllers "Sends commands and queries to" "HTTPS, JSON:API, session cookie"
        bulletin.web -> bulletin.realtime "Subscribes to notifications from" "WSS, signed ticket"
        bulletin.web -> osmTiles "Requests basemap tiles from" "HTTPS"
        bulletin.docs -> bulletin.api.controllers "Sends console requests from Scalar to" "HTTPS, JSON:API, session cookie"

        bulletin.api.controllers -> bulletin.api.security "Authenticates requests with" "In-process call"
        bulletin.api.controllers -> bulletin.api.buses "Dispatches commands and queries on" "In-process call"
        bulletin.api.controllers -> bulletin.api.realtimePublisher "Issues subscription tickets through" "In-process call"
        bulletin.api.console -> bulletin.api.buses "Dispatches commands on" "In-process call"
        bulletin.api.buses -> bulletin.api.commandHandlers "Routes commands to" "In-process call"
        bulletin.api.buses -> bulletin.api.queryProviders "Routes queries to" "In-process call"
        bulletin.api.buses -> bulletin.api.eventHandlers "Routes domain events to" "In-process call"
        bulletin.api.commandHandlers -> bulletin.api.domain "Changes state through" "In-process call"
        bulletin.api.commandHandlers -> bulletin.api.repositories "Loads and saves aggregates with" "In-process call"
        bulletin.api.repositories -> bulletin.api.buses "Records domain events on" "In-process call"
        bulletin.api.eventHandlers -> bulletin.api.realtimePublisher "Publishes notifications through" "In-process call, NotificationPublisher port"
        bulletin.api.repositories -> bulletin.database "Reads and writes aggregates in" "PostgreSQL wire protocol, Doctrine DBAL"
        bulletin.api.queryProviders -> bulletin.database "Reads read models from" "PostgreSQL wire protocol, Doctrine DBAL"
        bulletin.api.realtimePublisher -> bulletin.realtime "Publishes notifications to" "HTTPS, IAM-signed"
        bulletin.api.console -> bulletin.mapData "Reads the places file from" "HTTPS, presigned URL"
        bulletin.api.console -> bulletin.database "Runs migrations and the places import against" "PostgreSQL wire protocol, Doctrine DBAL"
        bulletin.api -> parameterStore "Reads secrets at start-up from" "HTTPS, ssm:GetParameters"

        bulletin.realtime -> bulletin.authorizer "Asks to authorise connections and subscriptions" "AWS Lambda invoke"
        bulletin.authorizer -> parameterStore "Reads the JWT public key from" "HTTPS, ssm:GetParameter"

        bulletin.mapBuilder -> geofabrik "Downloads the Spain extracts from" "HTTPS"
        bulletin.mapBuilder -> overpass "Queries outlying boundaries from" "HTTPS, Overpass QL"
        bulletin.mapBuilder -> bulletin.mapData "Writes places.geojsonl to" "Filesystem locally; HTTPS, S3 API when deployed"

        live = deploymentEnvironment "Live" {
            !var ENVIRONMENT "live"
            !var HOST_PREFIX ""
            !include c4_aws_environment.dsl
        }

        preview = deploymentEnvironment "Preview" {
            !var ENVIRONMENT "preview"
            !var HOST_PREFIX "preview."
            !include c4_aws_environment.dsl
        }

        local = deploymentEnvironment "Local" {
            developerMachine = deploymentNode "Developer machine" "Linux, macOS or WSL2 with Docker; make up starts the stack." "Docker Compose (docker-compose.yml)" {
                browser = deploymentNode "Web browser" "Trusts the local CA nginx generates in docker/certs." "Web browser" {
                    web = containerInstance bulletin.web
                    docs = containerInstance bulletin.docs
                }
                nginx = infrastructureNode "nginx" "Terminates TLS for the dev.app, dev.api, dev.doc and dev.realtime hostnames: serves apps/web/dist and apps/docs/dist, passes API requests to php and proxies the websocket to realtime." "nginx (docker/nginx)"
                php = deploymentNode "php" "Runs requests and console commands; php-test runs the same image on bulletin_test for the test suites." "PHP-FPM 8.5 (docker/php)" {
                    api = containerInstance bulletin.api
                }
                realtimeService = deploymentNode "realtime" "Speaks the AppSync Events protocol, ignores publish signatures, and runs the production authorizer in-process with the key from apps/api/config/jwt." "Node.js (docker/realtime)" {
                    realtime = containerInstance bulletin.realtime
                    containerInstance bulletin.authorizer
                }
                postgres = deploymentNode "postgres" "Holds bulletin and bulletin_test in the social-bulletin-data volume." "PostgreSQL 17, PostGIS (docker/postgres)" {
                    containerInstance bulletin.database
                }
                map = deploymentNode "map" "Tools profile, started only by make map-data." "osmium-tool (docker/map)" {
                    containerInstance bulletin.mapBuilder
                }
                checkout = deploymentNode "Repository checkout" "Bind-mounted into every service at /app." "Host filesystem" {
                    containerInstance bulletin.mapData
                }
            }
            tileServers = deploymentNode "OpenStreetMap tile servers" "Public tile service under OpenStreetMap's usage policy (ADR-0024)." "OpenStreetMap Foundation" {
                softwareSystemInstance osmTiles
            }
            geofabrikServers = deploymentNode "Geofabrik download server" "Daily OpenStreetMap extracts." "Geofabrik GmbH" {
                softwareSystemInstance geofabrik
            }
            overpassServers = deploymentNode "Overpass API servers" "Public Overpass instance." "overpass-api.de" {
                softwareSystemInstance overpass
            }

            developerMachine.browser.web -> developerMachine.nginx "Loads the compiled bundle from" "HTTPS"
            developerMachine.browser.docs -> developerMachine.nginx "Loads the documentation site from" "HTTPS"
            developerMachine.nginx -> developerMachine.php.api "Passes API requests to" "FastCGI"
            developerMachine.nginx -> developerMachine.realtimeService.realtime "Proxies the websocket to" "HTTP upgrade"
        }
    }

    views {
        systemContext bulletin "SystemContext" "Who uses Social Bulletin and what it depends on." {
            include *
            autoLayout lr
        }

        container bulletin "Containers" "The deployable and runnable parts of Social Bulletin and how they talk." {
            include *
            autoLayout lr
        }

        component bulletin.api "ApiComponents" "Inside the API: the Symfony layer in apps/api and the framework-free core in packages/core (ADR-0005, ADR-0021)." {
            include *
            autoLayout tb
        }

        !var ENVIRONMENT "live"
        !var VIEW_PREFIX "Live"
        !include c4_aws_views.dsl

        !var ENVIRONMENT "preview"
        !var VIEW_PREFIX "Preview"
        !include c4_aws_views.dsl

        deployment bulletin local "LocalDeployment" "Where the system runs on a developer machine with Docker Compose (ADR-0002)." {
            include *
            autoLayout lr
        }

        styles {
            element "Element" {
                background #1168bd
                color #ffffff
                shape roundedbox
            }
            element "Person" {
                background #08427b
                shape person
            }
            element "External" {
                background #8a8a8a
            }
            element "Container" {
                background #438dd5
            }
            element "Component" {
                background #85bbf0
                color #000000
            }
            // Nodes are boundaries around the instances, so they stay light and let the blue containers stand out.
            element "Deployment Node" {
                background #ffffff
                color #444444
                stroke #888888
            }
            element "Infrastructure Node" {
                background #f2f2f2
                color #222222
                stroke #888888
            }
            element "Browser" {
                shape webbrowser
            }
            element "Database" {
                shape cylinder
            }
            element "Storage" {
                shape folder
            }
        }
    }

}
