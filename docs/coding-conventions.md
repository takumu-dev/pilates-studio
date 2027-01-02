# Coding conventions

These rules apply to all code in this repository. **[checked]** means that `composer check` fails when the code breaks the rule. A review checks the other rules.

Some rules name code that does not exist yet. The first change that needs this code adds it as this document describes it.

## Modules

The application has ten modules. Each module owns its tables, and no module reads or changes the tables of a different module.

| Module | What it does | Menu numbers |
| --- | --- | --- |
| `Schedule` | Sessions: plan, repeat, change, cancel | 100–199 |
| `Booking` | Bookings, private requests, attendance | 200–299 |
| `Credits` | Credits: add, use, return, expire, history | 300–399 |
| `Sales` | Products, purchases, invoices, pauses, refunds | 400–499 |
| `Payments` | Payments by staff, and payments through a gateway | 500–599 |
| `Places` | Locations, rooms, spots, and the local day | 600–699 |
| `People` | Users, roles, consent, personal data | 700–799 |
| `InstructorPay` | Rates, and the pay for a month | 800–899 |
| `Reports` | Reports for the owner and the managers | 900–999 |
| `Messages` | Emails | No menu |

The user accounts of the starter kit are still in `app/Models/User.php` and `app/Http/`. All modules can use the class `User` until it moves to `People`.

### Folders

```text
app/Modules/Booking/
    Actions/    public: change data, for example BookSpot
    Queries/    public: read data, for example FindFreeSpots
    Data/       public: the values that actions and queries take and give
    Http/       private: controllers and form requests
    Models/     private: one model for each table of the module
    Jobs/       private: work for the queue
    Mail/       private: the emails of `Messages`
```

- Only `Actions`, `Queries` and `Data` are public. Other code cannot use a different class of the module. **[checked]** A module can have one more private folder for code that some of its actions share, for example `Roles/` in `People`.
- A public class does not take or give a model or a different private class. It uses data classes and simple values. If not, other modules can change a table through the model. **[checked]**
- An action has one public method, `handle()`. A query has one public method, `get()`. **[checked]**
- `DB::table()`, `DB::statement()` and similar calls are not permitted in `app/`, because they reach the tables of all modules. Use a model. **[checked]**
- A row stores the number of a row in a different module, for example `member_id`. The migration can add a foreign key, but the model has no relation to the other module.
- Only `People` stores a name, an email address or a phone number. Other modules store the number of the member. Then a deletion of personal data cannot miss a place.
- A controller has no business rules. It checks the form, calls one action or some queries, and gives the page.
- Put code in `app/Support/` only when two modules use it and it knows no module.

### Files that each module has for itself

Two changes in different modules must not touch the same file. For this reason, each module has its own files, and the application collects them. A name with two words has a hyphen here, for example `routes/modules/instructor-pay.php`. Only the PHP classes have the form `InstructorPay`.

| File | Contents |
| --- | --- |
| `routes/modules/booking.php` | Routes |
| `lang/en/booking.php`, `lang/id/booking.php` | Texts |
| `resources/js/modules/booking/menu.ts` | Items of the main menu |
| `resources/js/modules/booking/types.ts` | TypeScript types of its pages. Import them directly. |
| `resources/js/pages/booking/` | Pages |
| `database/seeders/Modules/BookingSeeder.php` | Demo data |
| `database/factories/Modules/Booking/Models/` | Factories. Each factory sets `$model`. |
| `tests/Feature/Booking/`, `tests/Browser/Booking/` | Tests |

A menu file gives its items with an `order` from the table of modules. The title is the key of a text:

```ts
export default [
    { title: 'booking.my_bookings', href: bookings(), icon: CalendarCheck, order: 200 },
] satisfies MenuItem[];
```

- `group` puts the item into a different part of the staff menu: `studio` for the work of a manager, and `settings` for the work of the owner. Without a group, the item is in the daily work, which also has a place at the bottom of a phone.
- `permission` shows the item only to users who have this permission, and `unless` hides it from users who have that one. With both, one page can have a different name for two roles.

A seeder that needs the data of a different module starts that seeder first. `callOnce()` makes sure that each seeder runs one time:

```php
$this->callOnce(PlacesSeeder::class);
```

## Actions

This action shows the rules of this section:

```php
final readonly class BookSpot
{
    public function __construct(private UseCredit $useCredit) {}

    /**
     * @throws Refusal
     */
    public function handle(int $spotId, int $memberId): int
    {
        try {
            return DB::transaction(function () use ($spotId, $memberId): int {
                $booking = Booking::query()->create(['spot_id' => $spotId, 'member_id' => $memberId]);
                $this->useCredit->handle($memberId);

                return $booking->id;
            });
        } catch (UniqueConstraintViolationException) {
            throw new Refusal(BookSpotRefusal::SpotTaken, ['spot' => $spotId]);
        }
    }
}
```

### Refuse a request

- When a rule does not permit a request, the action throws a `Refusal`. It does not return a result such as `false`, because a caller can forget to look at it.
- The reason is a case of an enum in `Data/` that implements `RefusalReason`. Its value is the key of the text, for example `booking.refusals.spot_taken`. Each reason has a text in both languages. **[checked]**
- Each method that can refuse says so with `@throws Refusal`. PHPStan also finds a refusal inside `DB::transaction()`. **[checked]**
- When the reason is a list and not one sentence, for example all overlaps of a repeat, the refusal has it in `details`. The page then shows the list in place of the message.
- A controller does not catch a `Refusal`. The class shows itself: the user goes back to the same page, sees the reason as a message, and the page has new data. The refusal is not in the error log.
- A task of the scheduler or the queue catches the `Refusal` and continues with the next item.
- A mistake in a form, for example an empty field, is not a refusal. A form request finds it, and the page shows it at the field.

### Transactions and locks

- An action that writes more than one row, or that checks before it writes, does all its work in one `DB::transaction()`. A refusal then undoes everything.
- Rules that two requests can break at the same time are also in the database, as a unique index, an exclusion constraint or a check. The action catches the error of the database outside the transaction and throws a `Refusal`. After such an error, PostgreSQL accepts no more commands in the same transaction.
- All locks use the same order: **location, room, session, owner roles, member, product, purchase, invoice counter, invoice**. Rows of the same kind are locked from the lowest number to the highest. A different order can cause a deadlock.
- Each module locks only its own rows. An action of a different module asks for the lock through a public action.
- After the last lock, read the state again. The data from before the lock can be old.
- A job starts only after the transaction is complete. **[checked]** An email is different: see the next section.

## Permissions

A person has one or more roles, and a staff user or an instructor has one or more own locations. Code asks for a permission and not for a role. The enum `Permission` of `People` has the one table that says which roles have it.

- A new kind of work is a case of `Permission`, with its roles. It also goes into the type `Permission` in `resources/js/modules/people/types.ts`.
- A route names its permission: `->can(Permission::ManageTeam)`. A user without the permission sees which roles can open the page.
- A route cannot know the location. The action checks it, and throws a `Refusal`:

    ```php
    if (! $this->findAccess->get($userId)->may(Permission::ManageTeam, $locationId)) {
        throw new Refusal(ChangeRolesRefusal::NotOwnLocation);
    }
    ```

- A page hides what the user cannot do: `const { can } = useAccess()`. This is only for a clear page. The server always checks again.
- Each route with a permission has a row in `tests/Feature/People/PermissionsTest.php`, which tries it with each role.
- `User::factory()->withRoles(Role::Manager, $locationId)` makes a user with a role. Without it, the user is a member. An owner or a manager also needs `->withTwoFactor()`: if not, each page goes to the setup of the two-factor sign-in.

### The history of changes

A change of a role, a price, a payment or a setting calls `RecordChange` in its transaction, with the old value and the new value. The database refuses to change or delete a row of the history. A new kind of change is a case of `ChangeKind`, and the page of the history shows its values.

## Emails

All emails go out through the action `SendMessage` of `Messages`. It puts the email in the queue, and the queue sends it in the language of the person who gets it.

```php
$this->sendMessage->handle($memberId, new LinkMessage(MessageKind::NewPassword, $link, $address, minutes: 60));
```

- Call the action inside the transaction of the change that the email tells about. The queue is in the same database, so the change and the email are saved together, or not at all. The emails of Laravel Fortify for a new password and a new account are an exception: the user can ask for them again.
- A failed email does not stop the caller. The queue tries again for about four hours, but not when the message has no more use (`isUseful()`).
- A task that sends emails at a fixed time gives an `occasion`, for example `session 12`. A person gets each kind of message one time for each occasion, also when the task runs again, runs late, or stops in the middle.
- A new kind of email is a case of `MessageKind`, with its texts in `lang/en/messages.php` and `lang/id/messages.php`: `subject`, `text`, `button` and `note`. **[checked]**
- An email has no text that a visitor or a member typed, and it does not have the name of the person. If not, a stranger can send a link in the name of the studio.

## Money, time and days

- Money is a whole number of rupiah, in the type `App\Support\Rupiah`. There are no decimals. The column has the type `bigInteger`, and its name ends with `_rupiah`.
- The page shows an amount with `rupiah()` from `@/lib/rupiah`, and a day with `dayText()` or `dayRange()` from `@/lib/localTime`.
- A calculation with a percentage uses whole numbers and rounds one time, at the end.
- `float()` and `double()` columns are not permitted, because they round their values. **[checked]**
- A time is in UTC, in the database and in PHP. The column has the type `timestamp`, and its name ends with `_at`.
- A day is a day at a location, in the type `App\Support\LocalDay`. The column has the type `date`, and its name ends with `_on`. A day has no time zone.
- Only `Places` knows the time zones. It answers four questions: which day is it now at this location, on which day is this time at this location, which time in UTC is this clock time on this day, and how does an email write this time at this location. Other code does not use `today()`, `startOfDay()`, `setTimezone()` and similar calls, because they give the day in UTC. **[checked]**
- `Rupiah` and `LocalDay` do not change after they are made. They accept no value that is not valid, and their methods give a new value.

## Names and texts

- One thing has one name in the code, in the database and on the pages. Do not use a second word for it.
- These words are easy to mix up:

| Use | Not |
| --- | --- |
| `session` for the event in a room | `class`, `appointment` |
| `credit` for the unit that a member buys | `session`, `token` |
| `spot` for a reformer or a mat on the map | `seat`, `bed` |
| `member` | `customer`, `client` |
| `instructor` | `teacher`, `trainer` |
| `location` | `branch`, `studio` |

- An action is a verb with an object: `BookSpot`, `CancelSession`. A query starts with `Find`, `List` or `Count`. An enum of reasons is the action with `Refusal`: `BookSpotRefusal`.
- A table name is the plural of its model, as Laravel does it. The sign-in sessions of Laravel are in the table `sign_ins`, because `sessions` has the sessions in a room.
- PHP code has no fixed text for the user. It uses a key: `__('booking.booked')`. The key must exist. **[checked]**
- A page uses the same texts with `t()` from `@/lib/texts`: `t('booking.book_spot', { spot: 'R7' })`. Write the full key, because the check does not find a key that the code puts together. The key must exist. **[checked]**
- Each text is in English and in Indonesian, with the same values such as `:spot`. **[checked]**
- A template has no fixed text, also not in `title`, `placeholder` or `aria-label`. **[checked]** The title of a page is in a function, because the texts come after the code of the page: `defineOptions({ layout: () => ({ title: t('schedule.title') }) })`.
- Indonesian is the first language. Tests see the Indonesian texts, unless they select English.
- A new form field needs its Indonesian name in `attributes` of `lang/id/validation.php`. If not, the error shows the name from the code.

## Pages

- The colors, the type sizes and the spacing are in `resources/css/app.css`. A page uses their names, for example `bg-card` or `text-muted-foreground`, and no color value of its own.
- A page uses the shared components: `PageTitle`, `Button`, `Badge`, `Alert` and `Card` from `components/ui/`, and `FormField` for a field with its label, help and error.
- A page is first for a phone. The smallest target for a finger is 44 × 44 pixels, and the page has no scroll to the side at a width of 360 pixels.
- A state has an icon or a word with its color, because not all people see the difference between the colors.
- A page that belongs to a different page has a `back` in its layout: `layout: () => ({ back: { title: t('booking.choose_spot'), href: schedule() } })`. On a phone, it then has a back button in place of the menu.

## Tests

A test does what a user or an outside system does, and checks what they can see. It does not check private classes, table names or the order of calls. Such a test breaks when the code changes, although the application is correct.

There are three test points:

| Test point | What it tests |
| --- | --- |
| **HTTP requests**, in `tests/Feature/` | All rules. The test signs in, sends requests, moves the clock, runs the scheduler, and reads the result from the next page, the emails or an export. It uses a real PostgreSQL database. |
| **The gateway contract** | Each payment gateway, also the mock gateway, passes the same tests with saved messages. |
| **The browser**, in `tests/Browser/` | The main flows, in the size of a phone. |

Only one kind of test is permitted below these points: for each rule that the database protects, one test goes around the application and proves that the database refuses the wrong data.

- Factories can make the start situation of a test. The result comes from a page, an email or an export.
- A test for requests at the same time uses real connections. A test inside one transaction cannot find this problem.
- A rule with days has tests for the last minute of a day and for more than one time zone.
- `tests/Architecture/` and `tests/PhpStan/` check these conventions and not the application.

### Prove the credit and money rules

A mistake in a credit or an amount costs real money, so a green test is not sufficient. It must also be able to fail. A change of `Credits`, `Sales`, `Payments` or `InstructorPay` does these steps:

1. Write at least one test for each rule. The name of the test says the rule in plain words.
2. When all tests are green, break one rule in the code. For example, change `<=` to `<`, remove a condition, or remove a lock.
3. Run the tests. One or more tests must fail. If all tests are green, the rule has no real test: write one.
4. Put the code back, and do the same with the next rule.
5. Put a table in the pull request: the rule, the break, and the test that failed.

## Strict checks

- Each PHP file starts with `declare(strict_types=1)`, and each class is `final` or `abstract`. **[checked]**
- PHPStan runs at its highest level with the [strict rules](https://github.com/phpstan/phpstan-strict-rules). ESLint uses the strict rules with types, and each warning is an error. **[checked]**
- A check that is off has its reason beside it in `phpstan.neon` or `eslint.config.js`.
- An exception for one line of PHP names the check and the reason. **[checked]**

    ```php
    // @phpstan-ignore phpstanApi.method (composer.lock keeps the version of PHPStan)
    ```

- An exception in TypeScript or Vue goes into `eslint.config.js` with its reason. A comment in the code cannot turn a rule off. **[checked]**
- `docker compose run --rm app composer fix` corrects the format.
