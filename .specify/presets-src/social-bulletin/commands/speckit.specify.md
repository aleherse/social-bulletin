## Project rules: writing the specification

These rules extend the steps above.

- Right below the `**Status**:` line, write this comment, so whoever edits the spec later knows the allowed values:

  ```markdown
  <!--
    Allowed values (set by hand, nothing automates it):
    Draft | In Progress | Implemented | Superseded by NNN-name | Abandoned
    Only the feature named under "Active feature" in AGENTS.md is read by agents.
  -->
  ```

- Acceptance scenarios are the source material for test tasks (Constitution Principle I).
  Write each one so a test can assert it: a concrete input and a concrete, observable outcome, never "works correctly".
- Every user story becomes at least one end-to-end journey later (Principle II),
  so describe each story's happy path as a user actually walks it.
