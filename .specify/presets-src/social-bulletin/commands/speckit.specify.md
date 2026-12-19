## Project rules: writing the specification

These rules extend the steps below; the branch check comes before every one of them.

- Before anything else, check the current branch. On the default branch (`live`), stop and ask the user
  to create the feature's branch with `wt switch --create <branch>` (ADR-0017) and run the command there.
- Right below the `**Status**:` line, write this comment, so whoever edits the spec later knows the allowed values:

  ```markdown
  <!--
    Allowed values (set by hand, nothing automates it):
    Draft | In Progress | Implemented | Superseded by NNN-name | Abandoned
  -->
  ```

- Acceptance scenarios are the source material for test tasks (Constitution Principle I).
  Write each one so a test can assert it: a concrete input and a concrete, observable outcome, never "works correctly".
- Every user story becomes at least one end-to-end journey later (Principle II),
  so describe each story's happy path as a user actually walks it.
