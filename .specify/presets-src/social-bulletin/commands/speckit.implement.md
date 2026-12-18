## Project rules (Constitution Principles I and V)

These rules extend the steps above.

- **Tests first, seen failing**: every test task is mandatory.
  Write it, run it, and see it fail for the expected reason before starting the implementation task it covers.
  A test that passes before the code exists proves nothing: fix the test.
- **Comments are exceptional**: make the code self-explanatory through naming and structure,
  and write a comment only when it carries what the code cannot — a why, an external constraint, a deliberate deviation.
  Do not narrate readable code, and do not commit commented-out code.
  Machine-read annotations (PHPDoc/PHPStan types, `@throws`, reasoned suppressions, `#[Trace]` attributes) are exempt.
