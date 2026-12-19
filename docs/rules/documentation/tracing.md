# Documentation / Tracing

## documentation-tracing-0001: Tag the method or test, after its comments

**WHEN** marking code or a test as covering a requirement in `docs/specs/reqs`

**THEN** put one tag per line, `[<type>->req~<name>~<revision>]`, directly above the method, test or statement
that covers it, after any comment on it, in every language — never on a whole class or file.

**Example:**

| Artifact                              | Tag, directly above                                  |
|---------------------------------------|------------------------------------------------------|
| PHP method or constant                | `#[Trace('[impl->req~…~1]')]`, after the docblock    |
| PHPSpec `it_…` / PHPUnit `test…`      | `#[Trace('[utest->…]')]` / `#[Trace('[itest->…]')]`  |
| Behat `Scenario:`                     | `# [atest->req~…~1]`                                 |
| Vitest `it(…)` / Playwright `test(…)` | `// [utest->…]` / `// [etest->…]`                    |
| TS function or constant               | `// [impl->req~…~1]`, after its JSDoc or comment     |

## documentation-tracing-0002: PHP tags go in the Trace attribute

**WHEN** tagging PHP code or tests

**THEN** use `#[Trace('…')]` (`SocialBulletin\Core\Domain\Helper\Trace`), one string literal per attribute on its own line —
never a `// […]` comment, which ECS's `CommentedOutCodeSniff` rejects, and never a built string, which OFT cannot read.

**Example:**

| Wrong                                       | Right                                                |
|---------------------------------------------|------------------------------------------------------|
| `// [impl->req~submit-rejects-non-draft~1]` | `#[Trace('[impl->req~submit-rejects-non-draft~1]')]` |
| `#[Trace('[impl->' . self::REQ . ']')]`     | one literal per `#[Trace]` line                      |

## documentation-tracing-0003: Web app tags sit on the deciding statement

**WHEN** tagging a component or hook in `apps/web/src`

**THEN** put the `// [impl->…]` comment above the component, hook, constant or statement that decides the behaviour,
not on the JSX it renders: the tag then marks the decision a test exercises, and survives markup changes.
A tag inside JSX (`{/* … */}`) still traces; use it only when no statement decides the behaviour.

**Example:** `apps/web/src/features/propose-movement/ui/submit-movement-button.tsx`

```tsx
// [impl->req~submit-button-only-for-drafts~1]
if (movement.status !== 'draft') {
  return null;
}
```

## documentation-tracing-0004: Contract tags above the route, work tags below

**WHEN** tagging an API operation or a realtime notification

**THEN** put `api` tags on the contract — above a controller's `#[JsonApi]`/`#[Route]`, or above the notification's
entry in `apps/api/config/asyncapi.yaml` — and `impl` tags on the code doing the work, below `#[Route]` when it is the
same method; never tag the generated `openapi.json` or `asyncapi.json`.

**Example:** `SubmitMovementController::__invoke`

```php
#[Trace('[api->req~submit-rejects-non-draft~1]')]
#[JsonApi(MovementTransformer::class, 'movements')]
#[Route('/api/movements/{id}/submit', name: 'api_movements_submit', methods: ['POST'])]
#[Trace('[impl->req~submit-proposes-described-draft~1]')]
public function __invoke(string $id, User $currentUser): Movement
```

## documentation-tracing-0005: A tag that must not count is built at runtime

**WHEN** a fixture, test input or message needs text shaped like a tag

**THEN** build it with `sprintf`: OFT counts every literal tag and reports it as coverage or as an orphan.

**Example:** `packages/core/spec/Domain/Helper/TraceSpec.php`

| Wrong                             | Right                                                  |
|-----------------------------------|--------------------------------------------------------|
| `'[impl->req~submit-movement~1]'` | `sprintf('[%s->%s]', 'impl', 'req~submit-movement~1')` |

## documentation-tracing-0006: A newly tagged folder joins OFT_INPUTS

**WHEN** a tag goes into a folder or file that `OFT_INPUTS` in the `Makefile` does not list yet

**THEN** add that folder or file to `OFT_INPUTS` in the same change — only sources and tests, never `vendor/`,
`node_modules/`, build output or generated documents: OFT has no exclude option.

**Example:** `apps/api/config/asyncapi.yaml` and `docker/map/build-map-data.sh` are listed as single files, not their folders.
