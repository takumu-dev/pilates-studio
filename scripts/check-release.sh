#!/bin/sh
# Runs the checks that only a release needs: the production image starts, migrates an empty
# database and answers.
set -eu
cd "$(git rev-parse --show-toplevel)"
project="pilates-release-check-$$"
image="$project-app"
passed="$(git rev-parse --git-dir)/check-release-passed"

clean_up() {
    docker rm --force "$project-app" "$project-db" >/dev/null 2>&1 || true
    docker network rm "$project" >/dev/null 2>&1 || true
    docker image rm "$image" >/dev/null 2>&1 || true
}
trap clean_up EXIT
rm -f "$passed"

if [ -n "$(git status --porcelain)" ]; then
    echo "The release checks must run on a commit. Commit or stash the changes first." >&2
    exit 1
fi

docker build --quiet --target production --tag "$image" .
docker network create "$project" >/dev/null
docker run --detach --name "$project-db" --network "$project" --tmpfs /var/lib/postgresql \
    --env POSTGRES_DB=pilates --env POSTGRES_USER=pilates --env POSTGRES_PASSWORD=pilates \
    postgres:18 >/dev/null

key="base64:$(head -c 32 /dev/urandom | base64)"
docker run --detach --name "$project-app" --network "$project" \
    --env APP_ENV=production --env APP_KEY="$key" --env APP_URL=http://localhost \
    --env LOG_CHANNEL=stderr --env DB_CONNECTION=pgsql --env DB_HOST="$project-db" \
    --env DB_DATABASE=pilates --env DB_USERNAME=pilates --env DB_PASSWORD=pilates \
    "$image" >/dev/null

try=0
until docker exec "$project-db" pg_isready --quiet --host=127.0.0.1 --username=pilates; do
    try=$((try + 1))
    [ "$try" -lt 60 ] || { echo "The database did not start." >&2; exit 1; }
    sleep 1
done
docker exec "$project-app" php artisan migrate --force

for path in /up / /login; do
    if ! docker exec "$project-app" curl --fail --silent --show-error --output /dev/null \
        --retry 20 --retry-delay 1 --retry-connrefused "http://localhost:8080$path"; then
        docker logs "$project-app" >&2
        echo "The application did not answer on $path." >&2
        exit 1
    fi
done
git rev-parse HEAD > "$passed"
echo "The release checks passed for $(git rev-parse --short HEAD)."
