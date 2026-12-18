#!/usr/bin/env bash
# Upgrade Spec Kit and re-apply this project's customisations, in the only order that keeps them.
#
# Spec Kit runs in the `speckit` tools container, pinned by SPECKIT_VERSION in docker/speckit/Dockerfile,
# so an upgrade is a pin bump. Run it from the repository root, then review and commit what it changed.
#
#   speckit-upgrade.sh            upgrade to the latest Spec Kit release
#   speckit-upgrade.sh v1.5.1     move to, or re-apply, a given release
#
# Steps:
#   1. pin the release in docker/speckit/Dockerfile and rebuild the image;
#   2. reinstall .specify/presets-src/social-bulletin (what `make speckit` does);
#   3. upgrade the claude integration with --force: it rewrites the managed skills, scripts and templates
#      from upstream, then reapplies the preset (doing it after step 2 records the composed skills,
#      so `specify integration status` stays OK);
#   4. update the extensions;
#   5. make every `git` extension hook mandatory again, and drop hooks for commands this project lacks
#      (e.g. taskstoissues): step 4 rebuilds .specify/extensions.yml from the extension manifests,
#      where they are optional and cover every upstream command, and Spec Kit has no project-level override;
#   6. check `specify integration status` is OK and flag an upstream change to the plan template the preset patches.
set -euo pipefail

preset=.specify/presets-src/social-bulletin
dockerfile=docker/speckit/Dockerfile
HOST_UID=${HOST_UID:-$(id -u)} HOST_GID=${HOST_GID:-$(id -g)}
export HOST_UID HOST_GID

speckit() { docker compose --profile tools run --rm --no-deps -T speckit "$@"; }
python_in_speckit() { docker compose --profile tools run --rm --no-deps -T --entrypoint python3 speckit "$@"; }

[ -f "$preset/preset.yml" ] || { echo "Run this from the repository root." >&2; exit 1; }
# Edits to the preset source are expected; anything else Spec Kit writes must be committed,
# so the upgrade's own diff is reviewable.
[ -z "$(git status --porcelain -- .specify .claude/skills "$dockerfile" ":(exclude)$preset")" ] \
    || { echo "Commit or stash the changes under .specify, .claude/skills and $dockerfile first (the preset source may stay edited)." >&2; exit 1; }

version=${1:-$(git ls-remote --tags --refs https://github.com/github/spec-kit.git 'v*' \
    | sed 's|.*refs/tags/||' | grep -E '^v[0-9]+\.[0-9]+\.[0-9]+$' | sort -V | tail -1)}
[ -n "$version" ] || { echo "Could not find the latest Spec Kit release." >&2; exit 1; }

echo "==> 1/6 Pinning Spec Kit $version and building the image"
sed -i "s/^ARG SPECKIT_VERSION=.*/ARG SPECKIT_VERSION=$version/" "$dockerfile"
docker compose --profile tools build speckit
speckit --version

echo "==> 2/6 Reinstalling the social-bulletin preset from $preset"
speckit preset remove social-bulletin >/dev/null 2>&1 || true
speckit preset add --dev "$preset"

echo "==> 3/6 Upgrading the claude integration"
speckit integration upgrade claude --force

echo "==> 4/6 Updating the extensions"
speckit extension update < <(yes)

echo "==> 5/6 Making the git extension hooks mandatory and dropping hooks of absent commands"
python_in_speckit - <<'EOF'
import pathlib, re

path = pathlib.Path('.specify/extensions.yml')
kept = []
event_kept = True
extension = None
mandatory = dropped = 0
for line in path.read_text().split('\n'):
    event = re.match(r'^  (before|after)_([a-z]+):$', line)
    if event:
        event_kept = pathlib.Path(f'.claude/skills/speckit-{event.group(2)}').is_dir()
        dropped += not event_kept
    elif not line or re.match(r'^\S', line):
        event_kept = True
    if not event_kept:
        continue
    entry = re.match(r'^  - extension: (\S+)', line)
    if entry:
        extension = entry.group(1)
    elif extension == 'git' and line == '    optional: true':
        line = '    optional: false'
        mandatory += 1
    kept.append(line)
path.write_text('\n'.join(kept))
print(f'{mandatory} git hook(s) made mandatory, {dropped} hook event(s) of absent commands dropped')
EOF

echo "==> 6/6 Checking the result"
status=$(speckit integration status 2>&1 | sed 's/\x1b\[[0-9;]*m//g')
echo "$status" | sed -n '1,10p'
grep -q '^Integration status: OK' <<<"$status" \
    || { echo "The integration status is not OK: inspect the findings above before committing." >&2; exit 1; }

# The preset replaces plan-template's Constitution Check section, so an upstream change there needs a person.
if git diff --quiet -- .specify/templates/plan-template.md; then
    echo "Upstream left plan-template unchanged: the preset needs no review."
else
    echo "Upstream changed plan-template; if its Constitution Check section changed, port what is useful"
    echo "into $preset/templates/plan-constitution-check.md, then run this script again to reinstall the preset:"
    git diff --stat -- .specify/templates/plan-template.md
fi
