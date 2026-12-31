<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Data\Role;
use App\Modules\Places\Models\Location;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $this->rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne(['name' => 'Rani Wijaya']);
});

/**
 * @param  array<string, mixed>  $changes
 */
function addMember(array $changes = [])
{
    return test()->actingAs(test()->rani)->from('/members/new')->post('/members', [
        'name' => 'Sari Utami',
        'email' => 'sari@example.com',
        'phone' => '0812 5550 0188',
        'home_location_id' => test()->kemang,
        'language' => 'id',
        ...$changes,
    ]);
}

function memberId(string $email = 'sari@example.com'): int
{
    return User::query()->where('email', $email)->sole()->id;
}

/**
 * @return string the link in the newest email
 */
function newestLink(): string
{
    return linkIn(array_last(sentEmails()));
}

/**
 * @param  array<string, mixed>  $changes
 */
function acceptAsMember(string $link, array $changes = [])
{
    test()->post('/logout');

    return test()->from($link)->post($link, [
        'password' => 'a new password',
        'password_confirmation' => 'a new password',
        'consent' => PrivacyText::VERSION,
        ...$changes,
    ]);
}

/**
 * @return list<string> the names that the search finds
 */
function found(string $search): array
{
    return array_column(test()->get('/members?'.http_build_query(['search' => $search]))->inertiaProps('members'), 'name');
}

test('the front desk adds a member, who sets the password and gives consent', function () {
    addMember()->assertRedirect('/members/'.memberId())
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Member ditambahkan. Undangan dikirim.']);

    [$email] = sentEmails();
    expect($email->getTo()[0]->toString())->toBe('sari@example.com')
        ->and($email->getSubject())->toBe('Akun Anda di studio kami')
        ->and($email->getTextBody())->toContain('7 hari')->not->toContain('Sari');

    $link = linkIn($email);
    $this->post('/logout');
    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->component('people/AcceptInvitation')
        ->where('invitation.email', 'sari@example.com')
        ->where('needsConsent', true));

    acceptAsMember($link, ['consent' => false])->assertSessionHasErrors('consent');
    $this->assertGuest();

    acceptAsMember($link)->assertRedirect('/schedule');
    // The link came by email, so the address is confirmed. The consent is there too.
    $session = SessionFactory::new()->createOne();
    $this->get("/sessions/{$session->id}/book")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('auth.roles', ['member'])
        ->where('auth.user.phone', '0812 5550 0188')
        ->where('auth.user.home_location_id', $this->kemang));
});

test('the emails and the pages of the new member are in the selected language', function () {
    addMember(['language' => 'en']);

    expect(sentEmails()[0]->getSubject())->toBe('Your account at our studio');
    acceptAsMember(newestLink());
    expect($this->get('/schedule')->inertiaProps('locale'))->toBe('en');
});

test('each field of a new member is necessary', function (string $field, mixed $wrong) {
    addMember([$field => ''])->assertSessionHasErrors($field);
    addMember([$field => $wrong])->assertSessionHasErrors($field);

    expect(found(''))->toBe([]);
})->with([
    ['name', ['a list']],
    ['email', 'no address'],
    ['phone', 'call me'],
    ['home_location_id', 999_999],
    ['language', 'fr'],
]);

test('the page of a new member shows the state of the account', function () {
    $this->freezeSecond();
    addMember();
    $page = '/members/'.memberId();

    $this->get($page)->assertInertia(fn (Assert $page) => $page
        ->component('people/Member')
        ->where('member.name', 'Sari Utami')
        ->where('member.email', 'sari@example.com')
        ->where('member.phone', '0812 5550 0188')
        ->where('member.homeLocationId', $this->kemang)
        ->where('member.isEmailConfirmed', false)
        ->where('account.isInvited', true)
        ->where('account.language', 'id')
        ->where('account.consentAt', null)
        ->where('account.memberSince', fn (string $time) => now()->equalTo($time)));

    acceptAsMember(newestLink());
    $this->post('/logout');

    $this->actingAs($this->rani)->get($page)->assertInertia(fn (Assert $page) => $page
        ->where('member.isEmailConfirmed', true)
        ->where('account.isInvited', false)
        ->where('account.consentAt', fn (string $time) => now()->equalTo($time)));
});

test('without a location, the front desk adds a member without a home location', function () {
    $this->rani->delete();
    $this->rani = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    Location::query()->delete();

    addMember(['home_location_id' => null])->assertSessionHasNoErrors();

    expect($this->get('/members/'.memberId())->inertiaProps('member.homeLocationId'))->toBeNull();
});

test('an address of a member shows the member who has it', function () {
    $dewi = User::factory()->createOne(['name' => 'Dewi Anggraini', 'email' => 'dewi@example.com']);

    addMember(['email' => 'Dewi@Example.com'])
        ->assertRedirect('/members/new')
        ->assertSessionHasErrors(['email' => 'Email ini sudah dipakai.']);

    $this->get('/members/new')->assertInertia(fn (Assert $page) => $page
        ->where('memberWithEmail.id', $dewi->id)
        ->where('memberWithEmail.name', 'Dewi Anggraini'));
    expect(sentEmails())->toBe([])
        ->and($dewi->refresh()->name)->toBe('Dewi Anggraini');
});

test('a different request that adds the same member first wins', function () {
    // The other request is ready after this one looked for the address.
    saveFirst(fn () => User::factory()
        ->createOne(['email' => 'sari@example.com']));

    addMember()->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Email ini sudah dipakai.']);

    expect(sentEmails())->toBe([]);
});

test('an invited member who joins the team keeps the name and the phone number', function () {
    addMember();
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();

    $this->actingAs($owner)->post('/team', [
        'name' => 'Different Name',
        'email' => 'sari@example.com',
        'phone' => '0812 5550 0100',
        'roles' => ['instructor'],
        'locations' => [$this->dago],
    ])->assertSessionHasNoErrors();

    expect(sentEmails())->toHaveCount(2)
        ->and($this->get('/members/'.memberId())->inertiaProps('member'))
        ->name->toBe('Sari Utami')->phone->toBe('0812 5550 0188');
});

test('an instructor with an account becomes a member and keeps the role, the name and the password', function () {
    $ayu = User::factory()->withRoles(Role::Instructor, $this->dago)->withoutConsent()
        ->createOne(['name' => 'Ayu Lestari', 'email' => 'ayu@example.com']);

    addMember(['name' => 'Different Name', 'email' => 'ayu@example.com'])
        ->assertRedirect("/members/{$ayu->id}")
        ->assertInertiaFlash('toast.message', 'Orang ini sudah punya akun. Sekarang juga menjadi member.');

    expect(sentEmails())->toBe([])
        ->and(found('ayu'))->toBe(['Ayu Lestari']);
    $this->post('/logout');
    $this->post('/login', ['email' => 'ayu@example.com', 'password' => 'password']);
    $this->get('/schedule')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('auth.roles', ['instructor', 'member'])
        ->where('auth.user.home_location_id', $this->kemang));

    // The person agrees to the privacy text before the first booking.
    $session = SessionFactory::new()->createOne();
    $this->get("/sessions/{$session->id}/book")->assertRedirect('/consent');
});

test('an invited instructor who becomes a member uses the invitation to the team', function () {
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $this->actingAs($owner)->post('/team', [
        'name' => 'Dimas Prakoso',
        'email' => 'dimas@example.com',
        'phone' => '0812 5550 0175',
        'roles' => ['instructor'],
        'locations' => [$this->dago],
    ])->assertSessionHasNoErrors();

    addMember(['email' => 'dimas@example.com']);

    expect(sentEmails())->toHaveCount(1);
    $link = newestLink();
    $this->post('/logout');
    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->where('invitation.name', 'Dimas Prakoso')
        ->where('needsConsent', false));
    acceptAsMember($link, ['consent' => null])->assertRedirect('/schedule');
    $this->get('/schedule')->assertOk();

    // The page of the invitation did not ask for the consent.
    $session = SessionFactory::new()->createOne();
    $this->get("/sessions/{$session->id}/book")->assertRedirect('/consent');
});

test('a person who left the team keeps the name and the password as a member', function () {
    User::factory()->withRoles([])->withoutConsent()
        ->createOne(['name' => 'Ayu Lestari', 'email' => 'ayu@example.com']);

    addMember(['name' => 'Different Name', 'email' => 'ayu@example.com']);

    expect(sentEmails())->toBe([])
        ->and(found('ayu'))->toBe(['Ayu Lestari']);
});

test('on a shared computer, the link of an invitation opens for the new member', function () {
    addMember();
    $link = newestLink();

    // A different member is signed in and must agree to the privacy text.
    $this->actingAs(User::factory()->withoutConsent()->createOne());
    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->component('people/AcceptInvitation')
        ->where('invitation.email', 'sari@example.com'));
});

test('a person who never accepted the invitation to the team can come back as a member', function () {
    User::factory()->withRoles([])->invited()->createOne(['name' => 'Wrong Name', 'email' => 'sari@example.com']);

    addMember()->assertRedirect('/members/'.memberId());

    expect(found('sari'))->toBe(['Sari Utami']);
    acceptAsMember(newestLink())->assertRedirect('/schedule');
});

test('the front desk sends the invitation again', function () {
    addMember();
    $page = '/members/'.memberId();
    $first = newestLink();
    $this->travel(8)->days();

    $this->from($page)->post("{$page}/invitation")->assertRedirect($page)
        ->assertInertiaFlash('toast.message', 'Email dikirim.');

    expect(sentEmails())->toHaveCount(2);
    acceptAsMember($first)->assertForbidden();
    acceptAsMember(newestLink())->assertRedirect('/schedule');

    // There is nothing to send after that.
    $this->post('/logout');
    $this->actingAs($this->rani)->from($page)->post("{$page}/invitation")
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Email ini sudah dikonfirmasi.']);
    expect(sentEmails())->toHaveCount(2);
});

test('a member who signed up gets the email check again, and not an invitation', function () {
    $member = User::factory()->unverified()->createOne();

    $this->actingAs($this->rani)->post("/members/{$member->id}/invitation");

    expect(sentEmails()[0]->getSubject())->toBe('Konfirmasi email Anda');
    $this->actingAs($member)->get(newestLink());
    expect($member->refresh()->hasVerifiedEmail())->toBeTrue();
});

test('a member with an old invitation asks for a new one', function () {
    addMember();
    $link = newestLink();
    $this->post('/logout');
    $this->travel(8)->days();

    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->component('people/InvitationExpired')->where('canRenew', true));
    $this->from($link)->put($link)->assertRedirect($link);

    expect(array_last(sentEmails())->getSubject())->toBe('Akun Anda di studio kami');
    acceptAsMember(newestLink())->assertRedirect('/schedule');
});

test('the front desk finds each member of the business', function (string $search, array $names) {
    foreach ([
        ['Dewi Anggraini', 'dewi.anggraini@example.com', '0812 5550 0142', $this->kemang],
        ['Dewi Puspita', 'dewi.puspita@example.com', '+62 813-5550-0117', $this->dago],
        ['Sri Dewi Lestari', 'sri_dewi@example.com', '0857 5550 6213', $this->kemang],
        ['Maya 100%', 'maya@example.com', '+62 21 555 0142', null],
    ] as [$name, $email, $phone, $home]) {
        User::factory()->createOne(['name' => $name, 'email' => $email, 'phone' => $phone, 'home_location_id' => $home]);
    }

    // Rani works in the studio and is not a member.
    $this->actingAs($this->rani);
    expect(found($search))->toBe($names);
})->with([
    'all' => ['', ['Dewi Anggraini', 'Dewi Puspita', 'Maya 100%', 'Sri Dewi Lestari']],
    'a part of the name' => ['DEWI', ['Dewi Anggraini', 'Dewi Puspita', 'Sri Dewi Lestari']],
    'the words in a different order' => [' lestari  sri ', ['Sri Dewi Lestari']],
    'the email address' => ['puspita@exam', ['Dewi Puspita']],
    'the phone number without spaces' => ['081255500142', ['Dewi Anggraini']],
    'the phone number with the code of the country' => ['+62 812 5550 0142', ['Dewi Anggraini']],
    'the phone number without the code of the country' => ['0813 5550', ['Dewi Puspita']],
    'the phone number with the code and without the plus' => ['6281255500142', ['Dewi Anggraini']],
    'a phone number at home, saved with the code of the country' => ['021 555 0142', ['Maya 100%']],
    'the end of the phone number' => ['6213', ['Sri Dewi Lestari']],
    'a word with the digits of a phone number' => ['dewi0142', []],
    'too few digits for a phone number' => ['55', []],
    'a person of the team' => ['rani', []],
    'a character with a meaning for the database' => ['%', ['Maya 100%']],
    'a different character with a meaning' => ['i_d', ['Sri Dewi Lestari']],
    'nobody' => ['sari utami', []],
]);

test('a long list says that it is not complete', function () {
    User::factory()->count(51)->create();
    $this->actingAs($this->rani);

    $this->get('/members')->assertInertia(fn (Assert $page) => $page->has('members', 50)->where('hasMore', true));
    $this->get('/members?search[]=x')->assertSessionHasErrors('search');
});

test('the page exists only for a member', function () {
    $this->actingAs($this->rani)->get("/members/{$this->rani->id}")->assertNotFound();
    $this->post("/members/{$this->rani->id}/invitation")->assertNotFound();
    $this->get('/members/999999')->assertNotFound();
});
