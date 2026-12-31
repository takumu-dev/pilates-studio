# Host the application

This guide tells how to install, upgrade, back up and restore the application. There are two ways:

| Way | What you do | Select it when |
| --- | --- | --- |
| [Your own server](#your-own-server) | You run all parts on one Linux server, for example a VPS. You make the backups. | You know Linux, or you want the lowest price. |
| [A managed service](#a-managed-service) | A service runs the containers and the database. It makes the backups. | You do not want to maintain a server. |

There is no release yet. Use the branch `develop` only to try this guide, and not for a real studio.

## What the application needs

- **Three processes from one image.** `web` shows the pages. `queue` does the work that takes time. `scheduler` starts the tasks that have a fixed time. All three must run all the time, and there must be only one `scheduler`.
- **PostgreSQL 18.** The database user must be the owner of the database, because the application makes its tables itself. It must also be able to add the extension `btree_gist`, which the database needs to refuse double bookings. In PostgreSQL 18, the owner of a database can do this when the extension is available.
- **An email service** that accepts SMTP. Members cannot confirm their address or set a new password without it. Set up SPF, DKIM and DMARC for the domain of the sender as the service describes. If not, the emails go to spam.
- **A domain name with HTTPS**, for example `studio.example.com`.
- **Environment variables.** [Environment variables](environment.md) is a part of this guide. It gives the name, the meaning and the default of each one.

The application stores all its data in PostgreSQL. A backup is thus one file from the database, and a copy of the environment variables.

> [!IMPORTANT]
> Keep a copy of the environment variables in a password manager, and not beside the backups. `APP_KEY` decrypts the two-factor secrets in the database. If you lose it, two-factor sign-in stops for each user, also after a restore.

## Your own server

These steps put all parts on one server with Docker. The web process gets the HTTPS certificate itself, so you need no other web server.

You need:

- a Linux server with 2 GB of memory and 15 GB of free disk space
- a DNS record that points your domain name to the server
- a firewall that permits only port 22 (SSH), 80 and 443 from the internet
- Git, rsync and [Docker Engine with the Compose plugin](https://docs.docker.com/engine/install/)
- a user that can run `docker` without `sudo`

### Install

1. Make a folder, and get the code. Replace `develop` with a released version, for example `v0.1.0`, when there is one.

    ```bash
    mkdir -p ~/pilates/backups
    chmod 700 ~/pilates ~/pilates/backups
    cd ~/pilates
    git clone https://github.com/takumu-dev/pilates-studio.git source
    git -C source checkout develop
    ```

2. Build the image. The tag must be the same version.

    ```bash
    docker build --pull --target production --tag pilates-studio:develop source
    ```

3. Make a key for the application and a password for the database.

    ```bash
    docker run --rm pilates-studio:develop php artisan key:generate --show
    openssl rand -hex 32
    ```

4. Make the file `~/pilates/.env` with your values. Put the key in `APP_KEY`, with `base64:` at its start, and the password in `DB_PASSWORD`. Keep the single quotes around `MAIL_PASSWORD`, because a `$` has a special meaning without them.

    ```ini
    STUDIO_VERSION=develop

    APP_KEY=
    APP_URL=https://studio.example.com
    SERVER_NAME=studio.example.com

    DB_HOST=db
    DB_DATABASE=pilates
    DB_USERNAME=pilates
    DB_PASSWORD=

    MAIL_MAILER=smtp
    MAIL_HOST=smtp.example.com
    MAIL_PORT=587
    MAIL_USERNAME=
    MAIL_PASSWORD=''
    MAIL_FROM_ADDRESS=studio@example.com
    ```

    Then permit only your user to read it, and save a copy in your password manager:

    ```bash
    chmod 600 .env
    ```

5. Make the file `~/pilates/compose.yaml`:

    ```yaml
    name: pilates-production

    x-app: &app
        image: pilates-studio:${STUDIO_VERSION}
        pull_policy: never
        env_file: .env
        restart: unless-stopped
        logging:
            driver: local
        depends_on:
            db:
                condition: service_healthy

    services:
        web:
            <<: *app
            command: web
            ports:
                - "${HTTP_PORT:-80}:80"
                - "${HTTPS_PORT:-443}:443"
            volumes:
                - certificates:/data

        queue:
            <<: *app
            command: queue
            stop_grace_period: 1m

        scheduler:
            <<: *app
            command: scheduler

        db:
            image: postgres:18
            restart: unless-stopped
            logging:
                driver: local
            environment:
                POSTGRES_DB: ${DB_DATABASE}
                POSTGRES_USER: ${DB_USERNAME}
                POSTGRES_PASSWORD: ${DB_PASSWORD}
            volumes:
                - database:/var/lib/postgresql
            healthcheck:
                test: ["CMD-SHELL", "pg_isready --host=127.0.0.1 --username=$$POSTGRES_USER"]
                interval: 5s
                retries: 12

    volumes:
        certificates:
        database:
    ```

    The application does not read `STUDIO_VERSION`, `HTTP_PORT` and `HTTPS_PORT`. They are only for this file. The last two change the ports on the server, and you do not need them for a usual installation.

6. Start the application, and look at the four containers. Each one must have the status `Up`.

    ```bash
    docker compose up --detach
    docker compose ps
    ```

7. Open your address in a browser, and make an account. The email with the link must arrive. Then the address, HTTPS, the database and the email service are correct.

8. Make this account the first owner, with your address. The account must have a confirmed address.

    ```bash
    docker compose exec web php artisan studio:make-owner you@example.com
    ```

    Then open the application again. It shows you how to set up the two-factor sign-in, which each owner and each manager must use. After this, add the other people on the page **Tim** (Team).

9. [Set up the backups](#back-up) before the studio uses the application.

### Back up

1. Make the file `~/pilates/backup.sh`. It writes a backup with the version of the application in its name, reads it again to make sure that it is complete, and then deletes the backups that are older than 30 days.

    ```sh
    #!/bin/sh
    set -eu
    umask 077
    cd "$(dirname "$0")"
    version="$(sed -n 's/^STUDIO_VERSION=//p' .env)"
    file="backups/$(date -u +%Y-%m-%d-%H%M%S)-$version.dump"

    docker compose exec -T db pg_dump --username=pilates --format=custom pilates > "$file.partial"
    docker compose exec -T db pg_restore --file=/dev/null < "$file.partial"
    mv "$file.partial" "$file"
    find backups -name '*.dump*' -mtime +29 -delete
    echo "$file"
    ```

2. Run it one time. It must show the name of the new file.

    ```bash
    chmod +x backup.sh
    ./backup.sh
    ```

3. Run it every 6 hours. Open the list of tasks with `crontab -e`, and add this line:

    ```text
    17 */6 * * * $HOME/pilates/backup.sh > /dev/null
    ```

4. Copy the backups to a different place each day, because a broken server loses its own backups too. The best way is a second computer that gets the files. Then an attacker on the server cannot delete or change the copies. Run these commands there, one time each day, with your user and your address:

    ```bash
    mkdir -p ~/pilates-backups
    rsync --archive --ignore-existing --include='*.dump' --exclude='*' user@studio.example.com:pilates/backups/ ~/pilates-backups/ \
        && find ~/pilates-backups -name '*.dump' -mtime +29 -delete
    ```

    The backups contain names, email addresses and phone numbers. Encrypt the disk of the second computer.

5. Each week, look at the date of the newest file on the second computer. No message tells you when a backup fails.

6. [Test a restore](#test-a-restore) before the opening, and then every three months.

You can lose the work that was done after the last backup: up to 6 hours with this plan. Change the time in step 3 if this is too much.

### Restore

Use these steps when the data is wrong or lost. All data goes back to the time of the backup.

If the server is lost, first do steps 1 to 5 of [Install](#install) on a new server, with these differences:

- Use the version in the name of the backup, or a newer one. Write it into `STUDIO_VERSION`. An older version cannot use the tables.
- Make no new values. Use the `.env` from your password manager.
- Copy the backup from the second computer into `~/pilates/backups`.

Then do these steps in `~/pilates`:

1. Stop the application, and start only the database.

    ```bash
    docker compose stop web queue scheduler
    docker compose up --detach --wait db
    ```

2. Keep the current data under a different name, and make an empty database.

    ```bash
    docker compose exec db psql --username=pilates --dbname=postgres --command="ALTER DATABASE pilates RENAME TO pilates_old_$(date +%H%M%S)"
    docker compose exec db createdb --username=pilates pilates
    ```

    If a later step fails, or if you selected the wrong backup, start again at step 1. Each time, the old data stays under its own name.

3. Find the name of the backup, and put it into the second command. The restore is complete when the command shows no message.

    ```bash
    ls -l backups
    docker compose exec -T db pg_restore --username=pilates --dbname=pilates --exit-on-error --single-transaction < backups/2027-01-31-061700-v0.1.0.dump
    ```

4. Start the application. If its version is newer than the backup, the web process upgrades the tables now.

    ```bash
    docker compose up --detach
    docker compose ps
    ```

5. Sign in, and look at the newest data. An email that waited in the queue at the time of the backup goes out again.

6. Do again what the studio did after the backup. If the data of a member was deleted after the backup, it is back: delete it again.

7. When all data is correct, find the names of the old databases, and delete each one:

    ```bash
    docker compose exec db psql --username=pilates --list
    docker compose exec db dropdb --username=pilates pilates_old_061700
    ```

8. On a new server, [set up the backups](#back-up) again.

### Upgrade

The application is off for one or two minutes. Read the notes of the [release](https://github.com/takumu-dev/pilates-studio/releases) first: before version 1.0, a new minor version can change an environment variable. These examples use version `v0.2.0`.

1. Get the new version, and build its image. The application continues to run.

    ```bash
    cd ~/pilates
    git -C source fetch --tags
    git -C source checkout v0.2.0
    docker build --pull --target production --tag pilates-studio:v0.2.0 source
    ```

2. Stop the application, and make a backup. Because nobody can change data now, this backup is complete. Write down its name.

    ```bash
    docker compose stop web queue scheduler
    ./backup.sh
    ```

3. Change `STUDIO_VERSION` to `v0.2.0` in `.env` and in the copy in your password manager. Then start the application. The web process upgrades the tables, and the other two processes wait for it. The upgrade is complete when each line with a table in the log ends with `DONE`.

    ```bash
    docker compose up --detach
    docker compose logs --tail=20 web
    ```

4. Sign in. The page of the account must show the new version.

**To go back to the old version**, get its code with `git -C source checkout`, change `STUDIO_VERSION` to it in both places, and [restore](#restore) the backup from step 2. The restore is necessary, because the old version cannot use the new tables.

After some days, remove the image of the old version with `docker image rm`, because each image uses about 800 MB.

Each month, also when there is no new version, install the security updates of the server, of PHP and of PostgreSQL. Update the server with its package manager, and then build the version in `.env` again. The last two commands delete the parts that no image uses now.

```bash
cd ~/pilates
git -C source checkout v0.2.0
docker build --pull --target production --tag pilates-studio:v0.2.0 source
docker compose pull db
docker compose up --detach
docker image prune --force
docker builder prune --force
```

Do not change `postgres:18` to a newer main version, for example `19`. The files of one main version do not work with a different one.

## A managed service

Many services run containers and PostgreSQL. This section names no service, because prices and functions change. It tells what the service must be able to do, and which values it needs.

### Select a service

The service must have:

- **Containers from a Dockerfile or from a private registry.** The image is for the type of processor that builds it.
- **Processes that run all the time.** Some services stop a container when no visitor comes. Turn this off for all three processes. If not, no emails go out and no task starts.
- **A new start when a process stops.** The queue stops when it cannot reach the database, for example during an update of the database. The service must start it again.
- **PostgreSQL 18 with automatic backups**, that you can restore to a time that you select, and that stay for a number of days that you select.
- **The extension `btree_gist`.** This query must show one row:

    ```sql
    SELECT name FROM pg_available_extensions WHERE name = 'btree_gist';
    ```

- **SMTP to the internet.** Some services block it. Ask before you pay.
- **A region near the studio**, for the containers and the database together. Each page makes some queries, so a long distance between the two makes each page slow.

### Install

1. Make the database, with a user that is its owner. When you make the database with SQL:

    ```sql
    CREATE ROLE pilates LOGIN PASSWORD 'a-long-random-password';
    GRANT pilates TO CURRENT_USER;
    CREATE DATABASE pilates OWNER pilates;
    ```

2. Give the service the image. If it builds from the repository, select a released version and the target `production`. If not, build the image on your computer and push it to your private registry:

    ```bash
    git clone --branch develop https://github.com/takumu-dev/pilates-studio.git
    docker build --pull --target production --tag registry.example.com/pilates-studio:develop pilates-studio
    docker push registry.example.com/pilates-studio:develop
    ```

3. Make a key, and save it in your password manager:

    ```bash
    docker run --rm registry.example.com/pilates-studio:develop php artisan key:generate --show
    ```

4. Set the same environment variables for the three processes: all from the section [Necessary](environment.md#necessary), and these:

    | Name | Value |
    | --- | --- |
    | `DB_SSLMODE` | `require`, if the database is not in the same private network. |
    | `TRUSTED_PROXIES` | The addresses of the proxy of the service. Use `*` only when nobody can open the container without the proxy. |
    | `SERVER_NAME` | Do not set it. The proxy of the service does the HTTPS. |
    | `PORT` | Do not set it if the service sets it. If not, tell the service that the web process uses port 8080. |

5. Make the three processes from the same image:

    | Start command | Kind | Number | Health check |
    | --- | --- | --- | --- |
    | `web` | Web service, with your domain name | 1 | HTTP, path `/up` |
    | `queue` | Worker without an address | 1 | None |
    | `scheduler` | Worker without an address | 1, never more | None |

    `/up` tells only that the web process answers. It does not test the database.

    If the start command of the service replaces the entry point of the image, use `/app/docker/start.sh web`, `/app/docker/start.sh queue` and `/app/docker/start.sh scheduler`.

6. Open your address, and make an account. The email with the link must arrive.

    If the link says that it is not valid, `TRUSTED_PROXIES` is wrong.

7. Make this account the first owner. Run this command in the container of `web`, with your address, as the service describes. Then continue as in step 8 of [Install](#install).

    ```bash
    php artisan studio:make-owner you@example.com
    ```

### Back up

1. Turn on the automatic backups of the database, and keep them for 30 days.

2. One time each week, also make a backup outside the service. Then you do not lose all data if you lose the account. Run this on a computer with an encrypted disk, with the values of your database. It asks for the password.

    ```bash
    docker run --rm --interactive --tty --user "$(id -u):$(id -g)" --volume "$PWD:/backups" \
        --env PGSSLMODE=require postgres:18 \
        pg_dump --host=db.example.com --username=pilates --format=custom --no-owner --file="/backups/pilates-$(date +%F).dump" pilates
    ```

    Delete the files that are older than 30 days.

### Restore

With an automatic backup:

1. Stop the three processes.
2. Restore the backup into a **new** database, as the service describes. Do not replace the old one.
3. Change `DB_HOST` and the other `DB_` variables of the three processes to the new database.
4. Start `web`, and then `queue` and `scheduler`.
5. Do steps 5 and 6 of [Restore](#restore) in the section "Your own server". They are the same for a managed service. Delete the old database when all data is correct.

With a backup file:

1. Stop the three processes.
2. Make a new empty database, as in step 1 of [Install](#install-1), but with a different name, for example `pilates_new`.
3. Fill it with the command below. Use the name of your file and of the new database.
4. Change `DB_DATABASE` of the three processes to the new database.
5. Continue with step 4 above.

```bash
docker run --rm --interactive --tty --volume "$PWD:/backups:ro" \
    --env PGSSLMODE=require postgres:18 \
    pg_restore --host=db.example.com --username=pilates --dbname=pilates_new --no-owner \
    --exit-on-error --single-transaction /backups/pilates-2027-01-31.dump
```

### Upgrade

1. Read the notes of the [release](https://github.com/takumu-dev/pilates-studio/releases).
2. If you build the image on your computer, build the new version and push it. The application continues to run.

    ```bash
    cd pilates-studio
    git fetch --tags
    git checkout v0.2.0
    docker build --pull --target production --tag registry.example.com/pilates-studio:v0.2.0 .
    docker push registry.example.com/pilates-studio:v0.2.0
    ```

3. Stop `queue` and `scheduler`, and then `web`. Many services start the new container before they stop the old one. The old code then works with the new tables for a short time, and this can cause errors.
4. Make a backup of the database by hand.
5. Start `web` with the new image. When `/up` answers, start `queue` and `scheduler` with the same image.

To go back, stop the three processes, restore the backup from step 4, and start the old image.

## Test a restore

A backup is only good when a restore works. This test uses your own computer, a different folder and a different project name, so it does not touch the real installation. You need Git and Docker with Compose. If there is no real installation yet, the test makes its own backup.

1. Get the code, and build the image. Replace `develop` with the version in the name of the backup, if you have one.

    ```bash
    mkdir -p ~/pilates-test/backups
    cd ~/pilates-test
    git clone https://github.com/takumu-dev/pilates-studio.git source
    git -C source checkout develop
    docker build --pull --target production --tag pilates-studio:develop source
    ```

2. Make the file `~/pilates-test/.env`. Only `STUDIO_VERSION` and `APP_KEY` come from the real installation. Do not copy its other values: with them, the test can change the real data or send emails to members. If there is no real installation, make a key as step 3 of [Install](#install) describes.

    ```ini
    COMPOSE_PROJECT_NAME=pilates-test
    STUDIO_VERSION=develop

    APP_KEY=
    APP_URL=http://localhost:8080
    SERVER_NAME=:80
    HTTP_PORT=8080
    HTTPS_PORT=8443

    DB_HOST=db
    DB_DATABASE=pilates
    DB_USERNAME=pilates
    DB_PASSWORD=only-for-this-test

    MAIL_MAILER=log
    ```

    Then permit only your user to read the files of the test, because the key and the backup are real:

    ```bash
    chmod 700 ~/pilates-test
    ```

3. Make the file `~/pilates-test/compose.yaml` as step 5 of [Install](#install) describes.

4. Copy the newest backup of the real installation into `~/pilates-test/backups`.

    If there is no real installation, make the file `~/pilates-test/backup.sh` as step 1 of [Back up](#back-up) describes. Start the application:

    ```bash
    docker compose up --detach
    ```

    Open <http://localhost:8080>, and make an account. The test sends no email, but writes it to the log. To confirm the address, open the link that this command shows:

    ```bash
    docker compose logs --no-log-prefix queue | grep --only-matching 'http://localhost:8080/email/verify/[^ &]*&signature=[0-9a-f]*' | tail -1
    ```

    Then make a backup, and delete all data of the test:

    ```bash
    chmod +x backup.sh
    ./backup.sh
    cd ~/pilates-test && docker compose down --volumes
    ```

5. Do steps 1 to 3 of [Restore](#restore) in `~/pilates-test`.

6. Start only the web process. The queue and the scheduler are not necessary for the test.

    ```bash
    docker compose up --detach web
    ```

7. Open <http://localhost:8080>, and sign in with your account. If the account uses two-factor sign-in, the code must also work: this proves that `APP_KEY` is correct. Look at the newest data, and compare it with the real installation. If there is no real installation, your name and your email address must be on the page **Settings**.

8. Write down the date, the time that you needed, and each step that was not clear.

9. Delete the test with its data:

    ```bash
    cd ~/pilates-test && docker compose down --volumes
    rm -rf ~/pilates-test
    ```

## How long to keep backups

Keep backups for 30 days, and then delete them. This is long enough to find a mistake that nobody saw immediately.

Do not keep them longer. When the studio deletes the personal data of a member, the data stays in the old backups until these are deleted. The privacy text of the studio must tell the members this time. The law can set a limit, so a lawyer must check the number of days.

## Online payment

The application takes no payments online at this time. Online payment is off until the installation has a payment gateway, and there is no gateway yet. Members pay at the front desk or by bank transfer.

A mock gateway is only for tests and demos, because it gives credits without money. An installation with `APP_ENV=production`, which is the default of the image, does not start with it.

## When something does not work

Read the log first: `docker compose logs --tail=50 web`, or the log page of the service.

| What you see | What to do |
| --- | --- |
| `Set APP_KEY` in the log | `APP_KEY` is empty. Use your saved key. Make a new one only for a new installation. |
| `Waiting for the web process to make the tables` in the log of the queue or the scheduler | This is correct for a short time. If the message stays, read the log of the web process. |
| `password authentication failed` in the log | `DB_PASSWORD` is not the password of the database. PostgreSQL in Docker uses the value from its first start, and a later change of `.env` does not change it. |
| The browser says that the connection is not safe | The certificate is not ready. The DNS record must point to the server, and the ports 80 and 443 must be open. |
| The link in the email says that it is not valid | Open the application only with the address in `APP_URL`. Behind a proxy, set `TRUSTED_PROXIES`. |
| No email arrives | Read the log of the web process and of the queue. The `MAIL_` variables are wrong, or the server or the service blocks SMTP. |
| Two-factor sign-in stopped for all users after a restore | Set `APP_KEY` to the key from the time of the backup. |
