#!/usr/bin/env bash
# Claude Code's WorktreeCreate and WorktreeRemove hooks (.claude/settings.json): every worktree an agent makes
# (EnterWorktree, subagent isolation, --worktree) goes through Worktrunk, so it gets the per-worktree .env,
# the .worktreeinclude files and `make init` (ADR-0017) like one made by hand with `wt switch --create`.
#
#   claude-worktree.sh create   reads {"name": ...} on stdin, creates branch <name> from the current HEAD
#                               in a new worktree, and prints the worktree's absolute path (the hook's contract)
#   claude-worktree.sh remove   reads {"worktree_path": ...} on stdin and removes that worktree; its branch
#                               is deleted only when merged, so an agent's unmerged commits survive
#
# Worktrunk's own output goes to stderr: stdout carries nothing but the path.
set -euo pipefail

command -v wt >/dev/null || { echo "Worktrunk (wt) is required: cargo install worktrunk" >&2; exit 1; }

field() {
    python3 -c 'import json, sys; print(json.load(sys.stdin).get(sys.argv[1]) or "")' "$1" <<<"$input"
}

input=$(cat)

case "${1:-}" in
    create)
        branch=$(field name)
        [ -n "$branch" ] || { echo "The WorktreeCreate input has no name." >&2; exit 1; }
        wt switch --yes --create "$branch" --base @ --no-cd >&2
        wt list --format=json | python3 -c '
import json, sys
for item in json.load(sys.stdin)["items"]:
    if item.get("branch") == sys.argv[1] and item.get("worktree"):
        print(item["worktree"]["path"])
        break
else:
    sys.exit(f"Worktrunk created no worktree for {sys.argv[1]}.")
' "$branch"
        ;;
    remove)
        path=$(field worktree_path)
        [ -n "$path" ] || { echo "The WorktreeRemove input has no worktree_path." >&2; exit 1; }
        wt -C "$path" remove --yes --foreground >&2
        ;;
    *)
        echo "Usage: $0 create|remove (JSON on stdin)" >&2
        exit 2
        ;;
esac
