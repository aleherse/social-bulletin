# Infrastructure / CI

## infrastructure-ci-0001: Narrowed checks stay inside each tool's paths

**WHEN** adding or changing a `Makefile` check that `FILES` narrows (the pre-commit hook passes it the staged files)

**THEN** pass the tool only the files inside the paths its own configuration analyses, so a narrowed run never judges
more than `make ci` does; with none left, report "no matching files" and skip.

**Example:**

| Wrong                                                 | Right                                                                          |
|-------------------------------------------------------|--------------------------------------------------------------------------------|
| `php_files = $(filter %.php,$(FILES))`                | `php_files = $(filter apps/api/src/%.php packages/core/src/%.php,$(FILES))`    |
| PHPStan handed `packages/core/spec/…Spec.php`         | the spec skipped: `phpstan.dist.neon` and `ecs.php` analyse `src` only         |

## infrastructure-ci-0002: PHP outside apps and packages joins ECS and PHPStan

**WHEN** adding PHP code outside `apps/api` and `packages/core`, such as a script under `scripts/`

**THEN** in the same change add its folder to `phpstan.dist.neon`, `ecs.php` and the `Makefile`'s `stan_files` and
`ecs_files` filters; without the filters the pre-commit hook skips its files (infrastructure-ci-0001).

**Example:**

| File                | Entry for `scripts/req-lint`                              |
|---------------------|-----------------------------------------------------------|
| `phpstan.dist.neon` | `- scripts/req-lint` under `paths`                        |
| `ecs.php`           | `__DIR__ . '/scripts/req-lint'` in `withPaths`            |
| `Makefile`          | `scripts/req-lint/%.php` in `stan_files` and `ecs_files`  |
