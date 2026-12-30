#!/bin/sh
# Puts a green status on the pushed commit, but only when that commit passed the checks.
#   scripts/signoff.sh           # signoff
#   scripts/signoff.sh release   # signoff and signoff/release
set -eu
cd "$(git rev-parse --show-toplevel)"
git_dir="$(git rev-parse --git-dir)"

has_passed() {
    [ "$(cat "$git_dir/$1" 2>/dev/null)" = "$(git rev-parse HEAD)" ]
}

has_passed check-passed || scripts/check.sh
gh signoff
if [ "${1:-}" = release ]; then
    has_passed check-release-passed || scripts/check-release.sh
    gh signoff release
fi
