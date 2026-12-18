// Fails when sources/database/schema.dbml is not valid DBML, printing where (ADR-0029); `make schema-check` judges whether it is current.
import { readFile } from 'node:fs/promises';
import { Parser } from '@dbml/core';

try {
  new Parser().parse(await readFile('sources/database/schema.dbml', 'utf8'), 'dbmlv2');
  console.log('sources/database/schema.dbml is valid DBML');
} catch (error) {
  for (const { message, location } of error.diags ?? [{ message: String(error) }]) {
    console.error(`sources/database/schema.dbml:${location?.start.line ?? '?'}:${location?.start.column ?? '?'} ${message}`);
  }
  process.exit(1);
}
