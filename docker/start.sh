#!/bin/sh
# Starts one process of the application: web, queue or scheduler. Runs all other commands as they are.
set -eu

# The shell ignores a stop request without this line. The host then waits, and kills the container.
trap 'exit 0' TERM INT

# The tables come from the web process. A queue or a scheduler that starts first must wait for them,
# also after an upgrade, because new code can fail with old tables.
wait_for_tables() {
    try=0
    until result="$(php artisan migrate:status --pending=1 --no-ansi 2>&1)"; do
        try=$((try + 1))
        if [ "$try" -ge 60 ]; then
            printf 'The tables are not ready:\n%s\n' "$result" >&2
            exit 1
        fi
        [ "$try" -gt 1 ] || echo "Waiting for the web process to make the tables."
        sleep 2
    done
}

process="${1:-web}"
case "$process" in
    web | queue | scheduler)
        if [ -z "${APP_KEY:-}" ]; then
            echo "Set APP_KEY. To make a key, run the image with: php artisan key:generate --show" >&2
            exit 1
        fi
        ;;
esac

case "$process" in
    web)
        php artisan migrate --force
        # Many managed services select the port, and give it in PORT.
        export SERVER_NAME="${SERVER_NAME:-:${PORT:-8080}}"
        exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
        ;;
    queue)
        wait_for_tables
        exec php artisan queue:work
        ;;
    scheduler)
        wait_for_tables
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
