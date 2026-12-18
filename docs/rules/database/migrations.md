# Database / Migrations

## database-migrations-0001: A schema change regenerates schema.dbml

**WHEN** a migration under `apps/api/migrations` creates, alters or drops a table, column, constraint or index,
or changes a comment

**THEN** in the same change, describe each new table, and each column whose name and type do not explain it,
with `COMMENT ON` in that migration; then run `make db` and `make schema` and commit `apps/docs/sources/database/schema.dbml`.
Never edit the DBML by hand: `make schema-check` fails the gate when it has drifted (ADR-0029).

**Example:**

| Wrong                                                    | Right                                                                      |
|----------------------------------------------------------|----------------------------------------------------------------------------|
| Adding a column to `apps/docs/sources/database/schema.dbml`       | A new migration, then `make db` and `make schema`                          |
| A `note:` typed into the DBML                            | `COMMENT ON COLUMN bulletin.movements.description IS '…'` in the migration |
| A `CHECK: draft \| proposed` note restating a constraint | The named `CHECK` constraint, which the dump lists under `checks`          |
