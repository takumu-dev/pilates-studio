<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Refusal;
use App\Support\RefusalReason;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;

enum TestRefusal: string implements RefusalReason
{
    case SpotTaken = 'test.refusals.spot_taken';
}

beforeEach(function () {
    Lang::addLines(['test.refusals.spot_taken' => 'Spot :spot is taken.'], 'en');
    Lang::addLines(['test.refusals.spot_taken' => 'Tempat :spot sudah terisi.'], 'id');

    Route::middleware('web')->post('/refuse', fn () => DB::transaction(function () {
        User::factory()->create(['email' => 'member@example.com']);

        throw new Refusal(TestRefusal::SpotTaken, ['spot' => 'R3']);
    }));
});

test('a refusal goes back to the page and shows its reason in the language of the user', function (string $language, string $text) {
    $this->withCookie('language', $language)->from('/login')->post('/refuse')
        ->assertRedirect('/login')
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => $text]);
})->with([
    ['en', 'Spot R3 is taken.'],
    ['id', 'Tempat R3 sudah terisi.'],
]);

test('a refusal undoes the changes of the action', function () {
    $this->post('/refuse');

    // The action made this user before it refused.
    $this->post(route('login.store'), ['email' => 'member@example.com', 'password' => 'password']);

    $this->assertGuest();
});

test('a refusal is not an error in the log', function () {
    Exceptions::fake();

    $this->post('/refuse');

    Exceptions::assertNothingReported();
});
