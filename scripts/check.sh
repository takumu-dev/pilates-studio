#!/bin/sh
# Runs all checks in the container, and remembers the commit that passed them.
set -eu
cd "$(git rev-parse --show-toplevel)"
passed="$(git rev-parse --git-dir)/check-passed"

require_clean_tree() {
    if [ -n "$(git status --porcelain)" ]; then
        echo "The checks must run on a commit. Commit or stash these changes first:" >&2
        git status --short >&2
        exit 1
    fi
}

rm -f "$passed"
require_clean_tree
# The packages must be the ones that the commit asks for.
docker compose run --rm app sh -c 'composer install --no-interaction --no-progress --quiet && npm ci --no-audit --no-fund --silent && composer check'
require_clean_tree
git rev-parse HEAD > "$passed"
echo "All checks passed for $(git rev-parse --short HEAD)."
