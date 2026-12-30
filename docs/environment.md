# Environment variables

All settings of the application come from environment variables. The production image has no settings of a studio and no secrets. It needs only PostgreSQL 18, an email service and these variables.

The three processes of one installation must have the same values. [Host the application](hosting.md) uses them step by step.

## Necessary

| Name | Meaning |
| --- | --- |
| `APP_KEY` | The secret key that encrypts cookies and two-factor secrets. Make it one time and keep it: with a new key, all users must sign in again, and two-factor sign-in stops for each user. |
| `APP_URL` | The address of the application, for example `https://studio.example.com`. All links use it, also the links in emails, so users must open the application with this address. |
| `DB_HOST` | The host name of the PostgreSQL server. |
| `DB_DATABASE` | The name of the database. The user must have the permission to make tables in it. |
| `DB_USERNAME` | The name of the database user. |
| `DB_PASSWORD` | The password of the database user. |
| `MAIL_MAILER` | How the application sends emails. Use `smtp`. The default, `log`, sends no email and writes it to the log. |
| `MAIL_HOST` | The host name of the SMTP server. |
| `MAIL_PORT` | The port of the SMTP server, for example `587`. |
| `MAIL_USERNAME` | The user name for the SMTP server. |
| `MAIL_PASSWORD` | The password for the SMTP server. |
| `MAIL_FROM_ADDRESS` | The email address of the sender. |

This command makes a key:

```bash
docker run --rm <image> php artisan key:generate --show
```

## Network

| Name | Default | Meaning |
| --- | --- | --- |
| `PORT` | `8080` | The port of the web process, for HTTP. Many managed services set it. |
| `SERVER_NAME` | `:8080` | The address of the web process. It replaces `PORT`. With a host name, for example `studio.example.com`, the web process uses the ports 80 and 443 (the host must permit this for a user without privileges) and gets an HTTPS certificate itself. Then keep the folder `/data` in a volume. |
| `TRUSTED_PROXIES` | none | The addresses of the proxies in front of the application, with commas between them. Set it when a proxy receives HTTPS and sends HTTP to the container. If not, the links that confirm an email address do not work, the cookies are not only for HTTPS, and all visitors have the address of the proxy. `*` trusts each address: use it only when nobody can open the container without the proxy. |

## Optional

| Name | Default | Meaning |
| --- | --- | --- |
| `APP_NAME` | `Pilates Studio` | The name on the pages and in the emails. After a change, all users must sign in again. |
| `APP_LOCALE` | `en` | The language of the application. |
| `APP_FALLBACK_LOCALE` | `en` | The language for a text that has no translation. |
| `APP_PREVIOUS_KEYS` | none | Old values of `APP_KEY`, with commas between them. With the old key here, a new `APP_KEY` does not stop a session or two-factor sign-in. |
| `DB_PORT` | `5432` | The port of the PostgreSQL server. |
| `DB_SSLMODE` | `prefer` | The encryption of the connection to PostgreSQL. Use `require` when the database is on a different network. `verify-full` also checks the certificate of the server, and then PostgreSQL needs `PGSSLROOTCERT`: `system`, or the path of a certificate file. |
| `DB_URL` | none | The full address of the database, for a managed service that gives only one value. Its parts replace the other `DB_` variables. |
| `MAIL_FROM_NAME` | `APP_NAME` | The name of the sender. |
| `MAIL_SCHEME` | none | `smtps` for an SMTP server that uses encryption from the start, usually on port 465. |
| `LOG_CHANNEL` | `stderr` | Where the log goes. The image writes it to the output of the container. |
| `LOG_LEVEL` | `debug` | The lowest level that goes into the log, for example `warning`. |
| `SESSION_LIFETIME` | `120` | The number of minutes without a request after which a user must sign in again. |
| `BCRYPT_ROUNDS` | `12` | The strength of the password encryption. A higher number is safer and slower. |

## Only for development

`.env.example` has the values for development. Do not change these variables in production.

| Name | Default | Meaning |
| --- | --- | --- |
| `APP_ENV` | `production` | `local` for development, `testing` for the tests. |
| `APP_DEBUG` | `false` | `true` shows the details of an error, with secrets, on the page. |
| `APP_FAKER_LOCALE` | `en_US` | The language of the example data. |
| `LOG_STACK` | `single` | The log channels that `LOG_CHANNEL=stack` uses. |
| `DB_CONNECTION` | `pgsql` | The kind of database. The application works only with PostgreSQL. |
| `CACHE_STORE` | `database` | Where the cache is. There is no Redis. |
| `SESSION_DRIVER` | `database` | Where the sign-in state is. |
| `QUEUE_CONNECTION` | `database` | Where the queue is. |
| `FILESYSTEM_DISK` | `local` | Where files are. The application stores no files at this time. |

The configuration files of Laravel read more variables, for example for Redis. The application does not support them, and they can change in each version.
