# syntax=docker/dockerfile:1

# PHP with the extensions that the application needs.
FROM dunglas/frankenphp:1-php8.5 AS base
RUN install-php-extensions bcmath intl opcache pcntl pdo_pgsql sockets zip
WORKDIR /app

# The tools that install packages and build the pages.
FROM base AS tools
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node:24-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# The image for development and for the checks. The code comes from a mounted folder.
FROM tools AS dev
# Keep this version equal to the version of playwright in package.json. From version 1.66, the
# server of Playwright stops when its input closes, and the browser plugin of Pest cannot use it.
ARG PLAYWRIGHT_VERSION=1.65.0
ENV PLAYWRIGHT_BROWSERS_PATH=/opt/browsers
RUN npx --yes "playwright@$PLAYWRIGHT_VERSION" install --with-deps --only-shell chromium \
    && rm -rf /root/.npm /var/lib/apt/lists/*
# The files that the container writes must belong to the user of the computer.
ARG USER_ID=1000
RUN useradd --uid "$USER_ID" --create-home developer \
    && chown -R developer /config/caddy /data/caddy
USER developer
ENV SERVER_NAME=:8080

FROM tools AS build
COPY . .
RUN composer install --no-dev --no-interaction --no-progress --classmap-authoritative \
    && npm ci --no-audit --no-fund \
    && npm run build \
    && php artisan view:clear \
    && rm -rf node_modules

# The image that runs the application. The web server, the queue and the scheduler use this image
# with a different start command: web, queue or scheduler.
FROM base AS production
# The web server has a file capability for the ports below 1024. A strict host permits no
# capabilities, and then the file does not start.
RUN setcap -r /usr/local/bin/frankenphp \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && useradd --uid 1000 app \
    && chown -R app /config /data
COPY --from=build --chown=app /app /app
USER app
# A host collects the output of a container, and a file in the container is lost after a restart.
ENV LOG_CHANNEL=stderr
EXPOSE 8080
# The health check of the base image asks the web server, so it always fails for the queue and the
# scheduler. To check the web process, a host opens /up.
HEALTHCHECK NONE
ENTRYPOINT ["/app/docker/start.sh"]
CMD ["web"]
