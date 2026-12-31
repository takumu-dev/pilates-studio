<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Data\Role;
use App\Modules\Places\Models\Location;
use Database\Factories\Modules\People\Models\ConsentFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Validation\Rules\Password;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
});

/**
 * @param  array<string, mixed>  $changes
 */
function signUp(array $changes = [])
{
    return test()->from('/register')->post('/register', [
        'name' => 'Dewi Anggraini',
        'email' => 'dewi@example.com',
        'phone' => '0812 5550 0142',
        'home_location_id' => test()->dago,
        'password' => 'a new password',
        'consent' => PrivacyText::VERSION,
        ...$changes,
    ]);
}

test('a visitor signs up, and then sees that the email address must be confirmed', function () {
    $this->get('/register')->assertInertia(fn (Assert $page) => $page
        ->component('auth/Register')
        ->where('locations.0.name', 'Kemang')
        ->where('locations.1.name', 'Dago'));

    signUp()->assertSessionHasNoErrors()->assertRedirect('/email/verify');

    $this->assertAuthenticated();
    $this->get('/email/verify')->assertInertia(fn (Assert $page) => $page
        ->component('auth/VerifyEmail')
        ->where('auth.roles', ['member'])
        ->where('auth.user.email', 'dewi@example.com')
        ->where('auth.user.phone', '0812 5550 0142')
        ->where('auth.user.home_location_id', $this->dago));
});

test('each field of the sign-up is necessary', function (string $field, mixed $wrong) {
    signUp([$field => ''])->assertSessionHasErrors($field);
    signUp([$field => $wrong])->assertSessionHasErrors($field);

    $this->assertGuest();
    expect(sentEmails())->toBe([]);
})->with([
    ['name', ['a list']],
    ['email', 'no address'],
    ['phone', 'call me'],
    ['home_location_id', 999_999],
    ['password', 'short'],
    ['consent', false],
    ['consent', ['a list']],
    // The person read an older text.
    ['consent', PrivacyText::VERSION + 1],
]);

test('the help of the password says all that the rules ask for', function () {
    expect($this->get('/register')->inertiaProps('passwordHelp'))->toBe('Minimal 8 karakter.');

    // The rules of the real application.
    Password::defaults(fn () => Password::min(12)->mixedCase()->numbers()->symbols());
    expect($this->get('/register')->inertiaProps('passwordHelp'))
        ->toBe('Minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.');
});

test('without the consent, no data is saved', function () {
    signUp(['consent' => false])->assertSessionHasErrors(['consent' => 'Baca kebijakan privasi, lalu centang persetujuan.']);

    // The address is still free.
    signUp()->assertSessionHasNoErrors();
});

test('the application keeps the day and the version of the privacy text', function () {
    $this->freezeSecond();
    signUp();
    $day = now();
    $this->travel(3)->days();

    $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->where('consent.privacyVersion', PrivacyText::VERSION)
        ->where('consent.givenAt', fn (string $time) => $day->equalTo($time)));
    $this->get('/privacy')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('people/Privacy')
        ->where('privacyVersion', PrivacyText::VERSION));
});

test('two clicks on the consent keep the first date', function () {
    $this->freezeSecond();
    $first = now()->subMinute();
    $member = User::factory()->withoutConsent()->createOne(['home_location_id' => $this->kemang]);
    // The other request saves the consent when this one starts to save.
    saveFirst(fn () => ConsentFactory::new()->createOne([
        'person_id' => $member->id,
        'privacy_version' => PrivacyText::VERSION,
        'given_at' => $first,
    ]));

    $this->actingAs($member)->post('/consent', ['consent' => PrivacyText::VERSION])->assertRedirect('/schedule');

    expect($this->get('/settings/profile')->inertiaProps('consent.givenAt'))->toBe($first->toJSON());
});

test('without a location, a person can sign up and select the home location later', function () {
    // A new studio makes the account of the owner first, and the owner adds the locations.
    Location::query()->delete();

    signUp(['home_location_id' => null])->assertSessionHasNoErrors()->assertRedirect('/email/verify');
    $member = User::query()->sole();
    $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.home_location_id', null)
        ->where('locations', []));
    $this->patch('/settings/profile', ['name' => 'Dewi', 'email' => $member->email])->assertSessionHasNoErrors();

    $this->post('/logout');
    $this->actingAs(User::factory()->withRoles([])->withoutConsent()->createOne());
    $this->post('/consent', ['consent' => PrivacyText::VERSION, 'home_location_id' => 5])->assertRedirect('/schedule');
    expect($this->get('/schedule')->inertiaProps('auth.roles'))->toBe(['member']);
});

test('an address that has an account cannot sign up again', function (User $user) {
    signUp(['email' => strtoupper($user->email)])
        ->assertSessionHasErrors(['email' => 'Email sudah terdaftar.']);

    $this->assertGuest();
    // The person has the same access as before.
    expect($this->actingAs($user)->get('/privacy')->inertiaProps('auth.user.name'))->toBe($user->name);
})->with([
    'a member' => fn () => User::factory()->createOne(),
    'an invited instructor' => fn () => User::factory()->withRoles(Role::Instructor, test()->kemang)->invited()->createOne(),
    'a person who left the team' => fn () => User::factory()->withRoles([])->createOne(),
]);

test('before the email check, a member sees the schedule but cannot book', function () {
    $session = SessionFactory::new()->createOne();
    signUp();

    $this->get('/schedule')->assertOk();
    $this->post("/sessions/{$session->id}/bookings")->assertRedirect('/email/verify');
    $this->get("/sessions/{$session->id}/book")->assertRedirect('/email/verify');

    // The link in the email goes back to the page that the member asked for.
    $this->get(linkIn(sentEmails()[0]))->assertRedirect("/sessions/{$session->id}/book");
    $this->get("/sessions/{$session->id}/book")->assertOk();
});

test('a member without a consent goes to the page of the consent', function () {
    $session = SessionFactory::new()->createOne();
    $member = User::factory()->withoutConsent()->createOne(['home_location_id' => $this->kemang]);
    $this->actingAs($member);

    $this->get('/schedule')->assertRedirect('/consent');
    $this->post("/sessions/{$session->id}/bookings")->assertRedirect('/consent');
    $this->get('/settings/profile')->assertRedirect('/consent');
    $this->get('/privacy')->assertOk();
    $this->get('/consent')->assertInertia(fn (Assert $page) => $page
        ->component('people/Consent')
        ->where('isNewText', false)
        // The location is known, so the page does not ask for it.
        ->where('locations', null));

    $this->post('/consent', ['consent' => false])->assertSessionHasErrors('consent');
    $this->get('/schedule')->assertRedirect('/consent');

    $this->post('/consent', ['consent' => PrivacyText::VERSION])->assertRedirect('/schedule');
    $this->get('/schedule')->assertOk();
    $this->get('/consent')->assertRedirect('/schedule');
});

test('a member without a consent can log out, change the language and open the first page', function () {
    $this->actingAs(User::factory()->withoutConsent()->createOne());

    $this->from('/consent')->put('/language', ['language' => 'en'])->assertRedirect('/consent');
    expect($this->get('/consent')->inertiaProps('locale'))->toBe('en');
    $this->get('/')->assertOk();
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

test('a new privacy text needs a new consent', function () {
    $member = User::factory()->withoutConsent()->createOne(['home_location_id' => $this->kemang]);
    ConsentFactory::new()->createOne([
        'person_id' => $member->id,
        'privacy_version' => PrivacyText::VERSION - 1,
    ]);

    $this->actingAs($member)->get('/schedule')->assertRedirect('/consent');
    $this->get('/consent')->assertInertia(fn (Assert $page) => $page->where('isNewText', true));
    $this->post('/consent', ['consent' => PrivacyText::VERSION])->assertRedirect('/schedule');
    $this->get('/schedule')->assertOk();
});

test('a person who works in the studio needs the consent only to book', function () {
    $session = SessionFactory::new()->createOne();
    $booking = "/sessions/{$session->id}/book";
    $rani = User::factory()->withRoles([Role::FrontDesk, Role::Member], $this->kemang)->withoutConsent()
        ->createOne(['home_location_id' => $this->kemang]);

    $this->actingAs($rani)->get('/schedule')->assertOk();
    $this->get($booking)->assertRedirect('/consent');
    // After the consent, the page that the person asked for opens.
    $this->post('/consent', ['consent' => PrivacyText::VERSION])->assertRedirect($booking);
    $this->get($booking)->assertOk();

    // A person of the team who is not a member has nothing to agree to.
    $this->actingAs(User::factory()->withRoles(Role::Instructor, $this->kemang)->withoutConsent()->createOne());
    $this->get('/schedule')->assertOk();
    $this->get('/consent')->assertRedirect('/schedule');
    $this->post('/consent', ['consent' => PrivacyText::VERSION])->assertRedirect('/schedule');
    expect($this->get('/schedule')->inertiaProps('auth.roles'))->toBe(['instructor']);
});

test('a person who left the team can become a member', function () {
    $person = User::factory()->withRoles([])->withoutConsent()->createOne();

    $this->actingAs($person)->get('/schedule')->assertRedirect('/consent');
    $this->get('/consent')->assertInertia(fn (Assert $page) => $page->where('locations.1.name', 'Dago'));
    $this->post('/consent', ['consent' => PrivacyText::VERSION])->assertSessionHasErrors('home_location_id');
    $this->post('/consent', ['consent' => PrivacyText::VERSION, 'home_location_id' => $this->dago])->assertRedirect('/schedule');

    $this->actingAs($person->fresh())->get('/schedule')->assertInertia(fn (Assert $page) => $page
        ->where('auth.roles', ['member'])
        ->where('auth.user.home_location_id', $this->dago));
});

test('a member changes the home location', function () {
    $member = User::factory()->createOne(['home_location_id' => $this->kemang]);
    $save = fn (mixed $locationId) => $this->actingAs($member)->patch('/settings/profile', [
        'name' => $member->name,
        'email' => $member->email,
        'home_location_id' => $locationId,
    ]);
    $home = fn () => $this->get('/settings/profile')->inertiaProps('auth.user.home_location_id');

    $save(999_999)->assertSessionHasErrors('home_location_id');
    $save('')->assertSessionHasErrors('home_location_id');
    expect($home())->toBe($this->kemang);

    $save($this->dago)->assertSessionHasNoErrors();
    expect($home())->toBe($this->dago);
});

test('the profile asks only a member for a home location', function () {
    $rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne();

    $this->actingAs($rani)->get('/settings/profile')->assertInertia(fn (Assert $page) => $page->where('locations', null));
    $this->patch('/settings/profile', [
        'name' => 'Rani',
        'email' => $rani->email,
        'home_location_id' => $this->kemang,
    ])->assertSessionHasNoErrors();

    expect($this->get('/settings/profile')->inertiaProps('auth.user'))
        ->name->toBe('Rani')->home_location_id->toBeNull();
});
