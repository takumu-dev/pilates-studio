# pilates-studio

A web application for a Pilates studio with one or more locations. Members book a specific reformer or mat on their phones. The studio sells packages and memberships, records payments, and calculates instructor pay.

The application is in early development. There is no release yet. At this time, a new member can sign up, give consent for the personal data, and confirm the email address. The front desk can find a member, or add a member who then gets an invitation. Each user can sign in and use two-factor sign-in. An owner or a manager invites the staff and the instructors, and each role sees only its own pages. The owner makes the locations, and the owner and the managers draw the room maps. The staff plan group classes on a weekly schedule and can repeat a class each week. The application refuses two classes at the same time for one instructor or in one room. The owner makes the packages and the memberships, and the front desk sells them: the member pays, the credits start, and the member gets a numbered invoice by email. A package has credits for a number of days. A membership has group credits for one month from the payment day, and there is no renewal yet. Each member sees the own credits and their last valid day. A member sees one day at one location, books a spot in a class up to 30 days ahead, and pays with the credit that expires first. A cancel 12 hours or more before the start returns the credit. The owner can change both numbers. The front desk books and cancels for a member with the same rules. Each user selects Indonesian or English for the pages and the emails.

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

Open <http://localhost:8000>. The pages start in Indonesian: select **EN** for English. Emails are not sent: the application writes them to `storage/logs/laravel.log`.

- If your user ID is not 1000, build with `USER_ID=$(id -u) docker compose build`.
- If port 8000 is in use, start with `APP_PORT=8001 docker compose up`.
- To see changes of the pages immediately, run `docker compose exec app npm run dev` in a second terminal.

To book a spot, fill the database with demo data. This command deletes all data in the database first:

```bash
docker compose run --rm app php artisan migrate:fresh --seed
```

Then sign in with one of these addresses and the password `password`:

| Address | Role |
| --- | --- |
| `test@example.com` | Member with 5 credits and one invoice |
| `sri.dewi@example.com` | Member with a package of 10 classes and old bookings in each state |
| `maya@example.com` | Member with a membership of 8 classes each month |
| `dewi.anggraini@example.com` | Member without credits |
| `ayu@example.com` | Instructor |
| `rani@example.com` | Front desk at Kemang |
| `bima@example.com` | Manager of Kemang |
| `nia@example.com` | Manager of Dago, before the setup of the two-factor sign-in |
| `larasati@example.com` | Owner |

Bima and Larasati also need a code of 6 digits. Add the key `JBSWY3DPEHPK3PXP` to an authenticator app, or use the recovery code `recovery-code-1` one time.

## Production image

One image runs the three processes of the application. It needs only PostgreSQL 18, an email service and [environment variables](docs/environment.md). [Host the application](docs/hosting.md) tells how to install, upgrade, back up and restore it.

```bash
docker build --target production --tag pilates-studio .
```

| Start command | Process |
| --- | --- |
| `web` (default) | Makes or upgrades the tables, and then answers HTTP on port 8080. `/up` tells if it is healthy. |
| `queue` | Waits for the tables, and then does the work that takes time, for example emails. |
| `scheduler` | Waits for the tables, and then starts the tasks that have a fixed time. Run only one. |

The image runs each other command as it is, for example `php artisan about`.

- If the host starts more than one web process, run `php artisan migrate --force` first, before the upgrade. Two web processes must not upgrade the tables at the same time.
- The host must start a process again when it stops, for example with `--restart unless-stopped`.

The version is in `config/app.php`, and a signed-in user sees it on the page of the account.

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

A release also needs `scripts/signoff.sh release`. It builds the production image, looks for files that must not be in it, starts the three processes with an empty database, opens the first pages and runs a job.

## Contribute

- `develop` is the default branch, and `main` has only released versions.
- Make a `feature/<name>` branch from `develop`, and open a pull request into `develop`.
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org).
- The [coding conventions](docs/coding-conventions.md) say where code goes, how a rule refuses a request, and how a change proves its credit and money rules.

## License

[MIT](LICENSE)
