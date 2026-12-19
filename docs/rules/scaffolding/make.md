# Scaffolding / Make

## scaffolding-make-0001: Make targets are for commands developers run

**WHEN** adding a command that only an automated step runs, such as a Spec Kit task

**THEN** give it no `Makefile` target: the step calls `docker compose run …` itself.
Commands developers or the gate run go through `make` (`docs/engineering/scaffolding/make.md`).

**Example:**

| Command            | Run by                         | Invoked from                                    |
|--------------------|--------------------------------|-------------------------------------------------|
| `make req-trace`   | developers and `make ci`       | `Makefile`                                      |
| `scripts/req-lint` | converge's last promotion task | `docker compose run …` in `speckit.converge.md` |
