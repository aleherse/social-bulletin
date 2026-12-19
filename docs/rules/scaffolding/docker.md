# Scaffolding / Docker

## scaffolding-docker-0001: The gate's tool images are built and cached with the stack

**WHEN** adding a command-line tool that a `make` target runs

**THEN** run it as a `docker-compose.yml` service under the `tools` profile with a pinned version, never on the host;
when `make ci` runs it from an image built in `docker/<tool>/`, build it in `make images`
and give it a `type=gha` cache scope in `docker-compose.ci.yml`.

**Example:**

| Tool                           | In `make ci` | `make images`                          | `docker-compose.ci.yml` |
|--------------------------------|--------------|----------------------------------------|-------------------------|
| `oft` (built)                  | yes          | `$(COMPOSE) --profile tools build oft` | `scope=oft`             |
| `speckit` (built)              | no           | —                                      | —                       |
| `structurizr` (pulled, pinned) | yes          | —                                      | —                       |
