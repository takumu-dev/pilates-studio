<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
});

/**
 * @return string the link in the invitation that Dimas gets
 */
function invite(string $role = 'instructor'): string
{
    test()->actingAs(test()->owner)->post('/team', [
        'name' => 'Dimas Prakoso',
        'email' => 'dimas@example.com',
        'phone' => '0812 5550 0175',
        'roles' => [$role],
        'locations' => [test()->kemang],
    ])->assertRedirect('/team');
    test()->post('/logout');

    return linkIn(array_last(sentEmails()));
}

function accept(string $link, string $password = 'a new password')
{
    return test()->from($link)->post($link, ['password' => $password, 'password_confirmation' => $password]);
}

test('a new person gets the invitation by email and sets the password', function () {
    $link = invite();

    [$email] = sentEmails();
    expect($email->getTo()[0]->toString())->toBe('dimas@example.com')
        ->and($email->getSubject())->toBe('Undangan ke tim studio')
        ->and($email->getTextBody())->toContain('7 hari')->not->toContain('Dimas');

    $this->get($link)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('people/AcceptInvitation')
        ->where('invitation.email', 'dimas@example.com')
        ->where('invitation.roles', ['instructor'])
        ->where('locations.0.name', 'Kemang'));

    accept($link)->assertRedirect('/schedule');
    // The link came by email, so the address is confirmed.
    $this->get('/schedule')->assertOk();

    $this->post('/logout');
    $this->post('/login', ['email' => 'dimas@example.com', 'password' => 'a new password'])->assertRedirect('/schedule');
    $this->assertAuthenticated();
});

test('an invited person cannot sign in before the first password', function (string $password) {
    invite();

    $this->post('/login', ['email' => 'dimas@example.com', 'password' => $password])->assertSessionHasErrors();
    $this->assertGuest();
})->with(['', 'password']);

test('an invited manager goes to the setup of the two-factor sign-in', function () {
    accept(invite('manager'));

    $this->followingRedirects()->get('/schedule')
        ->assertInertia(fn (Assert $page) => $page->component('people/TwoFactorSetup')->where('isRequired', true));
});

test('the link works one time', function () {
    $link = invite();
    accept($link);
    $this->post('/logout');

    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->component('people/InvitationExpired')->where('canRenew', false));
    accept($link, 'a different password')->assertForbidden();
    $this->post('/login', ['email' => 'dimas@example.com', 'password' => 'a different password']);
    $this->assertGuest();
});

test('after seven days, the person asks for a new invitation', function () {
    $link = invite();

    $this->travel(7 * 24 * 60 - 1)->minutes();
    $this->get($link)->assertInertia(fn (Assert $page) => $page->component('people/AcceptInvitation'));

    $this->travel(2)->minutes();
    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->component('people/InvitationExpired')->where('canRenew', true)->where('isSent', false));
    accept($link)->assertForbidden();

    $this->from($link)->put($link)->assertRedirect($link);
    $this->get($link)->assertInertia(fn (Assert $page) => $page->where('isSent', true));

    $emails = sentEmails();
    expect($emails)->toHaveCount(2)
        ->and($emails[1]->getTo()[0]->toString())->toBe('dimas@example.com');
    accept(linkIn($emails[1]))->assertRedirect('/schedule');
});

test('a changed link does not work', function () {
    $other = User::factory()->invited()->withRoles(Role::Manager, $this->kemang)->createOne();
    $link = invite();
    $dimas = User::query()->where('email', 'dimas@example.com')->sole();
    $link = str_replace("/{$dimas->id}/".sha1($dimas->email), "/{$other->id}/".sha1($other->email), $link);

    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->component('people/InvitationExpired')->where('canRenew', false));
    accept($link)->assertForbidden();
    $this->put($link)->assertForbidden();
});

test('the link stops when the person leaves the team', function () {
    $link = invite();
    $dimas = User::query()->where('email', 'dimas@example.com')->sole();
    $this->actingAs($this->owner)->delete("/team/{$dimas->id}")->assertRedirect('/team');
    $this->post('/logout');

    accept($link)->assertForbidden();

    // The owner can add the same address again, for example after a mistake in the name.
    expect(invite('front_desk'))->toContain("/invitations/{$dimas->id}/");
});

test('the team page sends the invitation again', function () {
    $this->freezeSecond();
    invite();
    $dimas = User::query()->where('email', 'dimas@example.com')->sole();
    $this->travel(2)->days();

    $this->actingAs($this->owner)->post("/team/{$dimas->id}/invitation")->assertRedirect('/team');

    expect(sentEmails())->toHaveCount(2);
    $this->get('/team')->assertInertia(fn (Assert $page) => $page
        ->where('team.1.invitedAt', fn (string $time) => now()->equalTo($time)));
    accept(linkIn(sentEmails()[1]))->assertRedirect('/schedule');
    $this->post('/logout');

    $this->actingAs($this->owner)->from('/team')->post("/team/{$dimas->id}/invitation")
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Undangan ini sudah diterima.']);
});
