SHELL := /bin/sh
COMPOSE := docker compose
MAKEFLAGS += --no-print-directory

# Simply expanded once: an exported recursive variable re-runs `id` for
# every recipe line's environment.
HOST_UID ?= $(or $(SUDO_UID),$(shell id -u))
HOST_GID ?= $(or $(SUDO_GID),$(shell id -g))
export HOST_UID := $(HOST_UID)
export HOST_GID := $(HOST_GID)

# Host ports for `make urls`, read from .env with the .env.dist defaults.
# Only these keys are read: including .env whole would re-export its
# COMPOSE_PROJECT_NAME over the gate's own. Recursive, so only `urls` pays
# for the reads, not every sub-make's parse.
env_value = $(shell sed -n 's/^$(1)=//p' .env 2>/dev/null | tail -n 1)
NODE_PORT = $(or $(call env_value,NODE_PORT),3000)
NGINX_HTTPS_PORT = $(or $(call env_value,NGINX_HTTPS_PORT),443)
POSTGRES_PORT = $(or $(call env_value,POSTGRES_PORT),5432)

RUN_PHP := $(COMPOSE) run --rm --no-deps php
RUN_NODE := $(COMPOSE) run --rm --no-deps node
OPENAPI_DUMP := $(COMPOSE) run --rm --no-deps -T --workdir /app/apps/api php php bin/console nelmio:apidoc:dump --format=json
ASYNCAPI_DUMP := $(COMPOSE) run --rm --no-deps -T --workdir /app/apps/api php php bin/console app:asyncapi:dump
STRUCTURIZR := $(COMPOSE) run --rm --no-deps -T structurizr
C4_MODEL := /app/apps/docs/sources/c4_model.dsl

# $(call in_order,<make command>,<targets>): one sub-make per target, one
# after the other, stopping at the first failure. Prerequisite lists only
# order targets without -j; this holds under `make -j` too.
in_order = $(foreach t,$(2),$(1) $(t) &&) :
# As in_order, but runs every target and fails if any did, like -k.
in_order_k = ( rc=0; $(foreach t,$(2),$(1) $(t) || rc=$$?;) exit $$rc )

# Focussed checks narrow to FILES (lint) or PATHS (tests), given from the
# repository root. Each check keeps the files it understands, strips the
# prefix its container works from, and says so when none are left.
FILES ?=
PATHS ?=
# Scope of each tool, as its config lists it, so narrowing never adds files the whole-project run skips.
# PHPStan skips packages/core/spec: PhpSpec is not analysable from apps/api/vendor.
ecs_files = $(filter apps/api/src/%.php apps/api/tests/%.php packages/core/src/%.php packages/core/spec/%.php,$(FILES))
stan_files = $(filter apps/api/src/%.php apps/api/tests/%.php packages/core/src/%.php,$(FILES))
web_files = $(patsubst apps/web/%,%,$(filter apps/web/%,$(FILES)))
# $(call narrowed,<matching files>,<command>): whole project without FILES,
# the matching files with it, nothing when FILES matches none.
narrowed = $(if $(FILES),$(if $(strip $(1)),$(2) $(1),@echo "$@: no matching files in FILES, skipped"),$(2) $(3))

# The local gate applies deterministic formatters; CI (which sets CI=true)
# checks them strictly.
ECS_MODE := $(if $(CI),,--fix)
PRETTIER_MODE := $(if $(CI),--check,--write --list-different)

.DEFAULT_GOAL := help

.PHONY: help
help: ## List supported targets and their purpose
	@awk 'BEGIN {FS = ":.*## "} /^[a-zA-Z0-9_-]+:.*## / {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

## --- Setup and daily use ----------------------------------------------------

.PHONY: init
init: ## Initialise (or update) everything from scratch; safe to re-run
	+@$(call in_order,$(MAKE),env images deps web-build docs-build map-data up db hooks setup-claude)

.PHONY: env
env: ## Create .env and docker-compose.override.yml from their .dist templates when missing
	@test -f .env || cp .env.dist .env
	@test -f docker-compose.override.yml || cp docker-compose.yml.dist docker-compose.override.yml

.PHONY: images
images: ## Build the container images
	$(COMPOSE) build

.PHONY: deps
deps: ## Install Composer and npm dependencies and the JWT key pair
	$(RUN_PHP) sh -ec '\
		composer install --working-dir=/app/packages/core --no-interaction; \
		composer install --working-dir=/app/apps/api --no-interaction; \
		cd /app/apps/api && php bin/console lexik:jwt:generate-keypair --skip-if-exists'
	$(RUN_NODE) sh -ec '\
		npm install --no-audit --no-fund --prefix /app/apps/web; \
		npm install --no-audit --no-fund --prefix /app/apps/docs; \
		npm install --no-audit --no-fund --prefix /app/infrastructure/app; \
		npm install --no-audit --no-fund --prefix /app/infrastructure/platform; \
		npm install --no-audit --no-fund --prefix /app/docker/realtime'

.PHONY: hooks
hooks: ## Install the Lefthook git hooks, using the node container to fetch the host's lefthook binary
	@os=$$(uname -s | tr '[:upper:]' '[:lower:]'); \
	cpu=$$(uname -m | sed 's/aarch64/arm64/;s/x86_64/x64/'); \
	$(RUN_NODE) npm install --no-audit --no-fund --ignore-scripts --prefix /app --os=$$os --cpu=$$cpu \
		&& node_modules/lefthook-$$os-$$cpu/bin/lefthook install

.PHONY: up
up: ## Start the development stack and wait until it is healthy
	$(COMPOSE) up -d --no-build --wait
	@$(MAKE) urls

.PHONY: urls
urls: ## Print the addresses the development stack serves
	@echo "Frontend (compiled, nginx): https://dev.app.social.aleherse.com$(if $(filter 443,$(NGINX_HTTPS_PORT)),,:$(NGINX_HTTPS_PORT))"
	@echo "Frontend (Vite dev server): https://dev.app.social.aleherse.com:$(NODE_PORT)"
	@echo "API:                        https://dev.api.social.aleherse.com$(if $(filter 443,$(NGINX_HTTPS_PORT)),,:$(NGINX_HTTPS_PORT))"
	@echo "OpenAPI document:           https://dev.api.social.aleherse.com$(if $(filter 443,$(NGINX_HTTPS_PORT)),,:$(NGINX_HTTPS_PORT))/api/doc.json"
	@echo "Documentation:              https://dev.doc.social.aleherse.com$(if $(filter 443,$(NGINX_HTTPS_PORT)),,:$(NGINX_HTTPS_PORT))"
	@echo "  HTTP API (Scalar):        https://dev.doc.social.aleherse.com$(if $(filter 443,$(NGINX_HTTPS_PORT)),,:$(NGINX_HTTPS_PORT))/api/"
	@echo "  Realtime events:          https://dev.doc.social.aleherse.com$(if $(filter 443,$(NGINX_HTTPS_PORT)),,:$(NGINX_HTTPS_PORT))/event/"
	@echo "Realtime (websocket):       wss://dev.realtime.social.aleherse.com$(if $(filter 443,$(NGINX_HTTPS_PORT)),,:$(NGINX_HTTPS_PORT))/event/realtime"
	@echo "PostgreSQL:                 localhost:$(POSTGRES_PORT) (bulletin/bulletin)"

.PHONY: down
down: ## Stop the development stack
	$(COMPOSE) down

.PHONY: ps
ps: ## List running containers
	$(COMPOSE) ps

.PHONY: logs
logs: ## Inspect all service logs, or one via `make logs service=php`
	$(COMPOSE) logs -f $(service)

.PHONY: console
console: ## Run a Symfony console command, e.g. `make console cmd="cache:clear"`
	$(COMPOSE) exec --workdir /app/apps/api php php bin/console $(cmd)

.PHONY: openapi
openapi: ## Regenerate apps/docs/sources/openapi.json, the OpenAPI document of the API
	$(OPENAPI_DUMP) > apps/docs/sources/openapi.json.tmp && mv apps/docs/sources/openapi.json.tmp apps/docs/sources/openapi.json

.PHONY: asyncapi
asyncapi: ## Regenerate apps/docs/sources/asyncapi.json, the AsyncAPI document of the realtime notifications
	$(ASYNCAPI_DUMP) > apps/docs/sources/asyncapi.json.tmp && mv apps/docs/sources/asyncapi.json.tmp apps/docs/sources/asyncapi.json

.PHONY: docs-lint
docs-lint: ## Validate apps/docs/sources/openapi.json with Redocly and asyncapi.json with the AsyncAPI CLI (whole project only: it judges the documents)
	$(RUN_NODE) npm run lint --prefix /app/apps/docs

.PHONY: docs-build
docs-build: ## Render the docs landing page, openapi.json (Scalar, /api/), asyncapi.json (AsyncAPI, /event/) and the C4 model (Structurizr, /architecture/) into apps/docs/dist
	$(RUN_NODE) npm run build --prefix /app/apps/docs
	+@$(MAKE) docs-c4-export

.PHONY: docs-c4-validate
docs-c4-validate: ## Validate apps/docs/sources/c4_model.dsl, the C4 model (whole project only: it judges the model)
	$(STRUCTURIZR) validate -workspace $(C4_MODEL)

.PHONY: docs-c4-export
docs-c4-export: ## Render apps/docs/sources/c4_model.dsl as the static Structurizr site at apps/docs/dist/architecture (after docs-build's page build, which empties dist)
	$(STRUCTURIZR) export -workspace $(C4_MODEL) -format static -output /app/apps/docs/dist/architecture

.PHONY: openapi-check
openapi-check: ## Check apps/docs/sources/openapi.json matches the routes (whole project only: it judges the generated document)
	@$(OPENAPI_DUMP) | diff -u apps/docs/sources/openapi.json - || { echo "apps/docs/sources/openapi.json is stale: run 'make openapi' and commit it"; exit 1; }

.PHONY: asyncapi-check
asyncapi-check: ## Check apps/docs/sources/asyncapi.json matches the notifications (whole project only: it judges the generated document)
	@$(ASYNCAPI_DUMP) | diff -u apps/docs/sources/asyncapi.json - || { echo "apps/docs/sources/asyncapi.json is stale: run 'make asyncapi' and commit it"; exit 1; }

.PHONY: shell
shell: ## Open an interactive shell in the PHP container (or another via `make shell service=node`)
	$(COMPOSE) exec $(or $(service),php) bash

# MAP_IMPORT=0 skips the OSM places import, leaving the @fixtures ones; the gate sets it.
# The import follows the snapshot and only reaches the development database,
# so the testing database and the suites' baseline never hold it.
MAP_IMPORT ?= 1

.PHONY: db
db: ## Create the development and testing databases from the @fixtures baseline (snapshotted for the suites), then import the map data into development when built
	$(COMPOSE) run --rm --workdir /app/apps/api php sh -ec '\
		php bin/console doctrine:database:create --if-not-exists; \
		php bin/console dbal:run-sql "CREATE SCHEMA IF NOT EXISTS bulletin"; \
		php bin/console dbal:run-sql "ALTER DATABASE bulletin SET search_path TO bulletin, public"; \
		php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration; \
		vendor/bin/behat --tags=@fixtures; \
		dslr --url "$$DSLR_DATABASE_URL" delete fixtures 2>/dev/null || true; \
		dslr --url "$$DSLR_DATABASE_URL" snapshot fixtures; \
		DATABASE_URL="$$DSLR_TEST_DATABASE_URL" php bin/console doctrine:database:create --if-not-exists; \
		dslr --url "$$DSLR_TEST_DATABASE_URL" restore fixtures; \
		if [ "$(MAP_IMPORT)" = 1 ] && [ -s /app/docker/map/places/places.geojsonl ]; then \
			php bin/console app:places:import --no-debug /app/docker/map/places/places.geojsonl; \
		fi'

.PHONY: web-build
web-build: ## Build the production frontend bundle nginx serves, and the copy that talks to the test API
	$(RUN_NODE) npm run build
	$(COMPOSE) run --rm --no-deps -e VITE_API_URL=https://test.api.social.aleherse.com node npx vite build --outDir dist/test

## --- Map data (ADR-0024) ---------------------------------------------------

.PHONY: map-data
map-data: ## Build docker/map/places/places.geojsonl from OpenStreetMap; fails without Spain's outlying boundaries
	$(COMPOSE) run --rm map docker/map/build-map-data.sh

.PHONY: map-import
map-import: ## Replace the development database's places with docker/map/places/places.geojsonl (after `make map-data`); without debug, whose query log would hold every geometry
	+@$(MAKE) console cmd="app:places:import --no-debug /app/docker/map/places/places.geojsonl"

## --- Focussed checks (FILES=... narrows linters, PATHS=... narrows tests) -----

.PHONY: lint
lint: ## Run every linter in parallel; narrow with FILES="apps/web/src/a.tsx packages/core/src/B.php"
	+@$(MAKE) -k -j --output-sync=target $(LINT_CHECKS)

.PHONY: php-deptrac
php-deptrac: ## Check PHP architecture boundaries with Deptrac (whole project only: it judges the dependency graph)
	$(RUN_PHP) apps/api/vendor/bin/deptrac analyse --config-file=deptrac.yaml --no-progress

.PHONY: php-stan
php-stan: ## Run PHPStan static analysis (FILES narrows)
	$(call narrowed,$(stan_files),$(RUN_PHP) apps/api/vendor/bin/phpstan analyse -c phpstan.dist.neon --no-progress)

.PHONY: php-ecs
php-ecs: ## Apply (locally) or check (CI) the PHP coding standard with ECS (FILES narrows)
	$(call narrowed,$(ecs_files),$(RUN_PHP) apps/api/vendor/bin/ecs check --config ecs.php --no-progress-bar $(ECS_MODE))

.PHONY: web-tsc
web-tsc: ## Type-check the frontend (whole project only: tsc -b builds project references)
	$(RUN_NODE) npx tsc -b

.PHONY: web-eslint
web-eslint: ## Lint the frontend with ESLint (FILES narrows)
	$(call narrowed,$(web_files),$(RUN_NODE) npx eslint --max-warnings 0 --no-warn-ignored,.)

.PHONY: web-knip
web-knip: ## Check frontend project hygiene with knip (whole project only: it looks for unused exports)
	$(RUN_NODE) npx knip

.PHONY: web-prettier
web-prettier: ## Apply (locally) or check (CI) frontend formatting with Prettier (FILES narrows)
	$(call narrowed,$(web_files),$(RUN_NODE) npx prettier $(PRETTIER_MODE) --ignore-unknown,.)

.PHONY: infra-test
infra-test: ## Run the infrastructure tests: CDK template assertions and the realtime authorizer (node:test)
	$(COMPOSE) run --rm --no-deps --workdir /app/infrastructure/app node npm test

.PHONY: realtime-test
realtime-test: ## Run the local AppSync Events stand-in's tests (node:test)
	$(COMPOSE) run --rm --no-deps --workdir /app/docker/realtime node npm test

.PHONY: infra-tsc
infra-tsc: ## Type-check the AWS CDK infrastructure app (whole project only)
	$(COMPOSE) run --rm --no-deps --workdir /app/infrastructure/app node npm run typecheck
	$(COMPOSE) run --rm --no-deps --workdir /app/infrastructure/platform node npm run typecheck

# Host-side by design, unlike every other target: see scripts/db-tunnel.sh.
# DB_TUNNEL_PROFILE and DB_TUNNEL_PORT reach the script through the environment.
.PHONY: db-tunnel
db-tunnel: ## Tunnel localhost:15432 to the shared platform database through the NAT instance (host-side: needs the AWS CLI and Session Manager plugin; DB_TUNNEL_PROFILE=deployer, DB_TUNNEL_PORT=15432)
	@scripts/db-tunnel.sh

.PHONY: tests
tests: ## Run the five test suites against the development stack
	+@$(call in_order,$(MAKE),php-unit api-integration api-tests web-unit web-e2e)

.PHONY: php-unit
php-unit: ## Run core PHPSpec specs; narrow with PATHS=packages/core/spec/UserServiceSpec.php
	$(COMPOSE) run --rm --no-deps --workdir /app/packages/core php vendor/bin/phpspec run --no-interaction $(patsubst packages/core/%,%,$(PATHS))

.PHONY: api-tests
api-tests: ## Run the Behat API suite (needs `make db`); narrow with PATHS=apps/api/features/session.feature
	$(COMPOSE) run --rm --workdir /app/apps/api php-test vendor/bin/behat $(patsubst apps/api/%,%,$(PATHS))

.PHONY: api-integration
api-integration: ## Run the PHPUnit integration suite (needs `make db`); narrow with PATHS=apps/api/tests/Integration/Movement
	$(COMPOSE) run --rm --workdir /app/apps/api php-test vendor/bin/phpunit $(patsubst apps/api/%,%,$(PATHS))

.PHONY: web-unit
web-unit: ## Run Vitest; narrow with PATHS=apps/web/src/pages/home/ui/home-page.test.tsx
	$(RUN_NODE) npx vitest run $(patsubst apps/web/%,%,$(PATHS))

.PHONY: web-e2e
web-e2e: ## Build the frontend, then run Playwright; narrow with PATHS=apps/web/e2e/session.spec.ts
	+@$(call in_order,$(MAKE),web-build web-e2e-run)

.PHONY: web-e2e-run
web-e2e-run: ## Run Playwright against the current frontend build (needs `make db`)
	$(COMPOSE) run --rm node-test npx playwright test $(patsubst apps/web/%,%,$(PATHS))

.PHONY: web-e2e-ui
web-e2e-ui: web-build ## Open the Playwright UI on https://test.app.social.aleherse.com:9323
	$(COMPOSE) run --rm -p 9323:9323 node-test npx playwright test --ui-host=0.0.0.0 --ui-port=9323

## --- The full gate ----------------------------------------------------------

# The gate runs under its own Compose project from docker-compose.yml alone:
# leaving out docker-compose.override.yml leaves out its published ports, so
# it never touches the development stack's containers or database and two
# checkouts can gate at once.
GATE_PROJECT := social-bulletin-gate-$(shell printf '%s' '$(CURDIR)' | cksum | cut -d' ' -f1)
GATE_COMPOSE_FILE ?= docker-compose.yml
GATE_ENV := COMPOSE_PROJECT_NAME=$(GATE_PROJECT) COMPOSE_FILE=$(GATE_COMPOSE_FILE) MAP_IMPORT=0
GATE := $(GATE_ENV) $(MAKE)

# The gate's stages, declared once: `make ci` runs them and `make ci-stages`
# lists them from here.
# - prepare: images and dependencies every later stage runs on.
# - cheap:   no service, build or suite; run together, every failure reported.
# - build:   unit suites, the production bundle and the database snapshot, in parallel.
# - suites:  the database-backed suites, one after the other: both restore
#            the same snapshot into the same database.
GATE_PREPARE := images deps
LINT_CHECKS := php-deptrac php-stan php-ecs openapi-check asyncapi-check docs-lint docs-c4-validate web-tsc web-eslint web-knip web-prettier infra-tsc
GATE_CHEAP := $(LINT_CHECKS)
GATE_BUILD := php-unit web-unit infra-test realtime-test web-build docs-build db
GATE_SUITES := api-integration api-tests web-e2e-run
GATE_STAGES := $(GATE_PREPARE) $(GATE_CHEAP) $(GATE_BUILD) $(GATE_SUITES)

# What a suite stage needs from earlier tiers when re-run on its own.
STAGE_NEEDS_api-integration := db
STAGE_NEEDS_api-tests := db
STAGE_NEEDS_web-e2e-run := web-build db

.PHONY: ci
ci: ## The full gate CI runs: prepare, cheap checks, then builds and suites, in an isolated Compose project
	+@status=0; \
	{ $(call in_order,$(GATE),$(GATE_PREPARE)) \
	  && echo "== cheap checks: $(GATE_CHEAP)" \
	  && $(GATE) -k -j --output-sync=target $(GATE_CHEAP) \
	  && echo "== build: $(GATE_BUILD)" \
	  && $(GATE) -k -j --output-sync=target $(GATE_BUILD) \
	  && echo "== suites: $(GATE_SUITES)" \
	  && $(call in_order_k,$(GATE),$(GATE_SUITES)); } || status=$$?; \
	$(MAKE) ci-down; \
	if [ $$status -eq 0 ]; then echo "== make ci: PASSED"; else echo "== make ci: FAILED"; fi; \
	exit $$status

.PHONY: ci-stages
ci-stages: ## List the gate's stages in the order `make ci` runs them
	@echo "prepare: $(GATE_PREPARE)"
	@echo "cheap:   $(GATE_CHEAP)"
	@echo "build:   $(GATE_BUILD)"
	@echo "suites:  $(GATE_SUITES)"

.PHONY: ci-stage
ci-stage: ## Diagnose one gate stage in the gate's own project, e.g. `make ci-stage STAGE=api-tests` (never a verdict)
	@test -n "$(filter $(STAGE),$(GATE_STAGES))" || { echo "Unknown STAGE '$(STAGE)'; see make ci-stages"; exit 2; }
	+@status=0; \
	$(call in_order,$(GATE),$(STAGE_NEEDS_$(STAGE)) $(STAGE)) || status=$$?; \
	$(MAKE) ci-down; \
	echo "== diagnostic only: a single stage is not the gate's verdict"; \
	exit $$status

.PHONY: ci-down
ci-down: ## Remove the gate's containers, network and database volume, keeping its package caches
	$(GATE_ENV) $(COMPOSE) down --remove-orphans
	docker volume rm --force $(GATE_PROJECT)_social-bulletin-data

## --- Housekeeping -----------------------------------------------------------

.PHONY: clean
clean: ## Safely remove recreated local artefacts and dependencies
	rm -rf apps/api/vendor packages/core/vendor apps/web/node_modules apps/web/dist infrastructure/app/node_modules infrastructure/platform/node_modules node_modules apps/api/var apps/api/.install.lock apps/web/.install.lock .deptrac.cache

.PHONY: destroy
destroy: ## Delete all containers, volumes and artefacts, including the gate's
	$(COMPOSE) down --volumes --remove-orphans --rmi local
	$(GATE_ENV) $(COMPOSE) down --volumes --remove-orphans --rmi local
	$(MAKE) clean

.PHONY: setup-claude
setup-claude: ## Create Claude Code links (.claude/skills/*, CLAUDE.md) if missing
	@mkdir -p .claude/skills
	@for skill in .agents/skills/*/; do \
		name=$$(basename "$$skill"); \
		[ -e ".claude/skills/$$name" ] || { ln -sfn "../../.agents/skills/$$name" ".claude/skills/$$name" && echo "Linked skill: $$name"; }; \
	done
	@[ -e CLAUDE.md ] || { ln -sfn AGENTS.md CLAUDE.md && echo "Linked: CLAUDE.md -> AGENTS.md"; }
