// Renders the documentation site into dist/ from sources/: a landing page at /, openapi.json with Scalar at /api/,
// asyncapi.json with the AsyncAPI React component at /event/, the schema.dbml browser at /database/ and the OpenFastTrace
// report, trace.html, at /requirements/.
// Each page loads its own copy of its bundle, or none, so the site works offline and needs no CDN. `make docs-c4-export` then adds the C4 model at /architecture/,
// which needs the Structurizr container rather than Node (ADR-0027).
import { cp, mkdir, readFile, rm, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { build } from 'esbuild';

// The "Try it" console sends its requests here; the document itself lists no servers.
const apiUrl = process.env.API_URL ?? 'https://dev.api.social.aleherse.com';

const scalarBrowser = join('node_modules', '@scalar', 'api-reference', 'dist', 'browser');
const asyncApiComponent = join('node_modules', '@asyncapi', 'react-component');

const openApi = JSON.parse(await readFile('sources/api/openapi.json', 'utf8')).info;
const asyncApi = JSON.parse(await readFile('sources/event/asyncapi.json', 'utf8')).info;

await rm('dist', { recursive: true, force: true });
await mkdir('dist/api', { recursive: true });
await mkdir('dist/event', { recursive: true });
await mkdir('dist/database/vendor', { recursive: true });
await mkdir('dist/requirements', { recursive: true });

// OpenFastTrace writes one self-contained page, its styles and scripts inline.
await cp('sources/requirements/trace.html', 'dist/requirements/index.html');

await cp(scalarBrowser, 'dist/api/scalar', {
  recursive: true,
  filter: (source) => !source.endsWith('.map'),
});
await cp('sources/api/openapi.json', 'dist/api/openapi.json');

// Scalar loads Inter and JetBrains Mono from fonts.scalar.com unless told not to; the page uses system fonts instead.
const configuration = {
  url: './openapi.json',
  servers: [{ url: apiUrl }],
  withDefaultFonts: false,
};

// The session is the httpOnly `token` cookie, which a cross-origin request only carries, and the response
// only sets, when it is sent with credentials. Scalar lets the page supply the `customFetch` it sends requests with.
await writeFile(
  'dist/api/index.html',
  `<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>${openApi.title}</title>
  </head>
  <body>
    <div id="app"></div>
    <script src="./scalar/standalone.js"></script>
    <script>
      Scalar.createApiReference('#app', {
        ...${JSON.stringify(configuration)},
        customFetch: (input, init) => fetch(input, { ...init, credentials: 'include' }),
      });
    </script>
  </body>
</html>
`,
);

await cp(join(asyncApiComponent, 'browser', 'standalone', 'index.js'), 'dist/event/standalone.js');
await cp(join(asyncApiComponent, 'styles', 'default.min.css'), 'dist/event/default.min.css');
await cp('sources/event/asyncapi.json', 'dist/event/asyncapi.json');

await writeFile(
  'dist/event/index.html',
  `<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>${asyncApi.title}</title>
    <link rel="stylesheet" href="./default.min.css" />
  </head>
  <body>
    <div id="asyncapi"></div>
    <script src="./standalone.js"></script>
    <script>
      AsyncApiStandalone.render(
        { schema: { url: './asyncapi.json' } },
        document.getElementById('asyncapi'),
      );
    </script>
  </body>
</html>
`,
);

// database/index.html parses schema.dbml in the browser with @dbml/core; the schema is written into the page,
// escaped so no `</script>` in a note can end the script early.
// @dbml/core only ships modules with bare imports, so it is bundled into one script; the rest are the packages' own builds.
// Its Parser also imports the ANTLR and legacy parsers of the SQL importers (MySQL, Postgres, MSSQL...), 20 MB the page never
// runs: it only parses 'dbmlv2', which goes through @dbml/parse. They are replaced by stubs that throw if ever called.
const sqlImporterStubs = {
  name: 'sql-importer-stubs',
  setup(esbuild) {
    esbuild.onLoad({ filter: /@dbml[\\/]core[\\/]lib[\\/]parse[\\/]ANTLR[\\/]ASTGeneration[\\/]index\.mjs$/ }, () => ({
      contents: "export const parse = () => { throw new Error('SQL import is not bundled in the schema page'); };",
    }));
    esbuild.onLoad({ filter: /@dbml[\\/]core[\\/]lib[\\/]parse[\\/]deprecated[\\/]\w+Parser\.mjs$/ }, ({ path: file }) => ({
      contents: `export const require_${file.match(/(\w+Parser)\.mjs$/)[1]} = () => ({});`,
    }));
  },
};
const schemaPage = await readFile('database/index.html', 'utf8');
const schemaPlaceholder = 'window.SCHEMA_DBML = null;';
if (!schemaPage.includes(schemaPlaceholder)) throw new Error(`database/index.html lost its "${schemaPlaceholder}" placeholder`);
const schemaSource = JSON.stringify(await readFile('sources/database/schema.dbml', 'utf8')).replaceAll('<', '\\u003c');
await writeFile('dist/database/index.html', schemaPage.replace(schemaPlaceholder, () => `window.SCHEMA_DBML = ${schemaSource};`));
await build({
  stdin: { contents: "export { Parser } from '@dbml/core';", resolveDir: '.', loader: 'js' },
  bundle: true,
  format: 'iife',
  globalName: 'dbml',
  platform: 'browser',
  minify: true,
  legalComments: 'none',
  outfile: 'dist/database/vendor/dbml-core.js',
  plugins: [sqlImporterStubs],
  logLevel: 'warning',
});
await cp(join('node_modules', 'mermaid', 'dist', 'mermaid.min.js'), 'dist/database/vendor/mermaid.min.js');
await cp(join('node_modules', 'marked', 'lib', 'marked.umd.js'), 'dist/database/vendor/marked.umd.js');
await cp(join('node_modules', 'dompurify', 'dist', 'purify.min.js'), 'dist/database/vendor/purify.min.js');

const documents = [
  { href: './api/', name: 'HTTP API', title: openApi.title, description: 'OpenAPI reference with a request console.' },
  {
    href: './event/',
    name: 'Realtime events',
    title: asyncApi.title,
    description: 'AsyncAPI reference for the notifications pushed to browsers.',
  },
  {
    href: './database/',
    name: 'Database',
    title: 'DBML schema',
    description: 'Every table, column, index, check and relationship of the bulletin schema, with ER diagrams, from apps/docs/sources/database/schema.dbml.',
  },
  {
    href: './architecture/',
    name: 'Architecture',
    title: 'C4 model',
    description: 'System context, containers and the API components, from apps/docs/sources/architecture/c4_model.dsl.',
  },
  {
    href: './requirements/',
    name: 'Requirements',
    title: 'Requirements trace',
    description: 'Each requirement in docs/specs, traced with OpenFastTrace to the code and tests that cover it, from apps/docs/sources/requirements/trace.html.',
  },
];

await writeFile(
  'dist/index.html',
  `<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Social Bulletin documentation</title>
    <style>
      :root { color-scheme: light dark; font-family: system-ui, sans-serif; }
      body { max-width: 40rem; margin: 4rem auto; padding: 0 1rem; line-height: 1.5; }
      ul { list-style: none; padding: 0; display: grid; gap: 1rem; }
      a { display: block; padding: 1rem 1.25rem; border: 1px solid currentcolor; border-radius: 0.5rem; text-decoration: none; color: inherit; }
      a:hover, a:focus-visible { border-width: 2px; padding: calc(1rem - 1px) calc(1.25rem - 1px); }
      strong { display: block; font-size: 1.125rem; }
      span { opacity: 0.75; }
    </style>
  </head>
  <body>
    <main>
      <h1>Social Bulletin documentation</h1>
      <ul>
${documents
  .map(
    ({ href, name, title, description }) =>
      `        <li><a href="${href}"><strong>${name}</strong><span>${title} — ${description}</span></a></li>`,
  )
  .join('\n')}
      </ul>
    </main>
  </body>
</html>
`,
);

console.log(
  `Rendered dist/: landing at /, ${openApi.title} at /api/ for ${apiUrl}, ${asyncApi.title} at /event/, the database schema at /database/; the C4 model follows at /architecture/`,
);
