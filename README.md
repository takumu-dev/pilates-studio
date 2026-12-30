# pilates-studio

A web application for a Pilates studio with one or more locations. Members book a specific reformer or mat on their phones. The studio sells packages and memberships, records payments, and calculates instructor pay.

The application is in early development. There is no release yet. At this time, a user can make an account, sign in, and use two-factor sign-in.

It uses Laravel 13, Vue 3 with Inertia 3, PostgreSQL 18 and FrankenPHP.

## Start the application

You need Git and Docker with Compose. PHP, Composer, Node.js, PostgreSQL and the test browser run in containers.

```bash
git clone https://github.com/takumu-dev/pilates-studio.git
cd pilates-studio
docker compose build
docker compose run --rm app composer setup
docker compose up
```

Open <http://localhost:8000>. Emails are not sent: the application writes them to `storage/logs/laravel.log`.

- If your user ID is not 1000, build with `USER_ID=$(id -u) docker compose build`.
- If port 8000 is in use, start with `APP_PORT=8001 docker compose up`.
- To see changes of the pages immediately, run `docker compose exec app npm run dev` in a second terminal.

## Checks

One command runs all checks: the format, the static analysis, the tests on PostgreSQL, the main flows in Chrome at phone size, and the search for packages with known security problems.

```bash
docker compose run --rm app composer check
```

`docker compose run --rm app composer fix` corrects the format.

The checks run on the computer of the developer, not on a server. [Lefthook](https://lefthook.dev) runs them before each push, and a failed check stops the push. Install the hook one time in each clone, after the setup:

```bash
npx lefthook install
```

Without Node.js on a Linux computer, use `node_modules/lefthook-linux-x64/bin/lefthook install`.

After the push, [gh-signoff](https://github.com/basecamp/gh-signoff) puts a green status on the commit. The script refuses a commit that did not pass the checks.

```bash
gh extension install basecamp/gh-signoff
scripts/signoff.sh
```

A release also needs `scripts/signoff.sh release`. It builds the production image, starts it with an empty database, and opens the first pages.

## Contribute

- `develop` is the default branch, and `main` has only released versions.
- Make a `feature/<name>` branch from `develop`, and open a pull request into `develop`.
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org).
- The [coding conventions](docs/coding-conventions.md) say where code goes, how a rule refuses a request, and how a change proves its credit and money rules.

## License

[MIT](LICENSE)
