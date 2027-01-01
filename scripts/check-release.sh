#!/bin/sh
# Runs the checks that only a release needs: the production image has only the files that it must
# have, and its three processes start together with an empty database.
set -eu
cd "$(git rev-parse --show-toplevel)"
project="pilates-release-check-$$"
image="$project-app"
passed="$(git rev-parse --git-dir)/check-release-passed"
processes="web queue scheduler port waiting"

clean_up() {
    for name in $processes db; do
        docker rm --force --volumes "$project-$name" >/dev/null 2>&1 || true
    done
    docker network rm "$project" >/dev/null 2>&1 || true
    docker image rm "$image" >/dev/null 2>&1 || true
}
trap clean_up EXIT
rm -f "$passed"

fail() {
    for process in $processes; do
        docker inspect "$project-$process" >/dev/null 2>&1 || continue
        echo "--- $process" >&2
        docker logs "$project-$process" >&2
    done
    echo "$1" >&2
    exit 1
}

# wait_for <seconds> <message on failure> <command...>
wait_for() {
    seconds=$1
    message=$2
    shift 2
    until "$@" >/dev/null 2>&1; do
        seconds=$((seconds - 1))
        [ "$seconds" -gt 0 ] || fail "$message"
        sleep 1
    done
}

log_has() {
    docker logs "$project-$1" 2>&1 | grep -q "$2"
}

if [ -n "$(git status --porcelain)" ]; then
    echo "The release checks must run on a commit. Commit or stash the changes first." >&2
    exit 1
fi

docker build --quiet --target production --tag "$image" .

# A file that is not in the repository can have secrets. The build makes only the files in the
# folders that this command skips.
files="$(docker run --rm --entrypoint find "$image" . \
    \( -path ./vendor -o -path ./public/build -o -path ./bootstrap/cache \
    -o -path ./resources/js/actions -o -path ./resources/js/routes -o -path ./resources/js/wayfinder \) -prune \
    -o -type f -print)"
extra="$(printf '%s\n' "$files" | sed 's|^\./||' | while read -r file; do
    git ls-files --error-unmatch "$file" >/dev/null 2>&1 || echo "$file"
done)"
[ -z "$extra" ] || fail "The image has files that are not in the repository: $extra"

docker run --rm --entrypoint php "$image" -r '
    $installed = require "vendor/composer/installed.php";
    $packages = array_filter($installed["versions"], fn (array $package) => $package["dev_requirement"]);
    echo implode(PHP_EOL, array_keys($packages));
    exit($installed["root"]["dev"] || $packages ? 1 : 0);
' || fail "The image has development packages."
for tool in composer node npm; do
    docker run --rm --entrypoint sh "$image" -c "! command -v $tool" || fail "The image has $tool."
done

# The build does not know the address of the installation, so the pages must have only relative links.
docker run --rm --entrypoint sh "$image" -c '! grep -rqE "https?://[a-z0-9.:-]+/register" public/build' ||
    fail "The pages have the address of the build in their links."

# The health check of the base image asks the web server, so it always fails for the other processes.
[ "$(docker image inspect --format '{{json .Config.Healthcheck.Test}}' "$image")" = '["NONE"]' ] ||
    fail "The image has a health check that is wrong for the queue and the scheduler."

docker network create "$project" >/dev/null
docker run --detach --name "$project-db" --network "$project" --tmpfs /var/lib/postgresql \
    --env POSTGRES_DB=pilates --env POSTGRES_USER=pilates --env POSTGRES_PASSWORD=pilates \
    postgres:18 >/dev/null
wait_for 60 "The database did not start." \
    docker exec "$project-db" pg_isready --quiet --host=127.0.0.1 --username=pilates

key="$(docker run --rm "$image" php artisan key:generate --show)"
# start <name> <process> <options...>: starts the process as a strict host does, without privileges.
start() {
    name=$1
    process=$2
    shift 2
    docker run --detach --name "$project-$name" --network "$project" \
        --cap-drop ALL --security-opt no-new-privileges \
        --env APP_KEY="$key" --env APP_URL=https://studio.example.com --env DB_HOST="$project-db" \
        --env DB_DATABASE=pilates --env DB_USERNAME=pilates --env DB_PASSWORD=pilates \
        --env TRUSTED_PROXIES='*' "$@" "$image" "$process" >/dev/null
}
# The queue and the scheduler start first, because a host does not always start the web process first.
start queue queue
start scheduler scheduler
start web web

for path in /up / /login; do
    wait_for 60 "The application did not answer on $path." \
        docker exec "$project-web" curl --fail --silent --output /dev/null "http://localhost:8080$path"
done

# Most hosts receive HTTPS in a proxy and send HTTP to the container. A visitor must not be able to
# change the address in the links, because an email with a new password link uses the same address.
page="$(docker exec "$project-web" curl --fail --silent --include --header 'X-Forwarded-Proto: https' \
    --header 'Host: other.example' --header 'X-Forwarded-Host: other.example' http://localhost:8080/login)"
case "$page" in
    *other.example*) fail "A visitor can change the address in the links." ;;
esac
printf '%s\n' "$page" | grep -q 'src="https://studio\.example\.com/' || fail "The pages do not use APP_URL."
printf '%s\n' "$page" | grep -qi '^set-cookie: .*session=.*; secure' || fail "TRUSTED_PROXIES has no effect."

docker exec "$project-web" php artisan tinker --execute="Artisan::queue('about')" >/dev/null
wait_for 60 "The queue did not run a job." log_has queue 'about.*DONE'
# The scheduler looks for tasks at the start of each minute. It writes the task that it runs, or that
# there is none at this time.
wait_for 90 "The scheduler did not look for tasks." log_has scheduler 'Running \[\|scheduled command'
docker exec "$project-scheduler" php artisan schedule:test --name=booking:send-reminders | grep -q DONE ||
    fail "The task that sends the reminders did not run."

version="$(docker exec "$project-web" php artisan tinker --execute="echo config('app.version')")"
[ -n "$version" ] || fail "The application has no version."

docker run --rm "$image" web 2>&1 | grep -q 'Set APP_KEY' || fail "There is no message about a missing APP_KEY."
start port web --env PORT=9000
wait_for 60 "The application did not answer on the port in PORT." \
    docker exec "$project-port" curl --fail --silent --output /dev/null http://localhost:9000/up
start waiting queue --env DB_HOST=missing.example
wait_for 60 "The queue does not wait for the tables." log_has waiting 'Waiting for'

for process in $processes; do
    docker stop --timeout 20 "$project-$process" >/dev/null
    code="$(docker inspect --format '{{.State.ExitCode}}' "$project-$process")"
    [ "$code" = 0 ] || fail "The $process process did not stop correctly. Its exit code is $code."
done

git rev-parse HEAD > "$passed"
echo "The release checks passed for $(git rev-parse --short HEAD), version $version."
