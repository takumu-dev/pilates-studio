<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Data\Role;
use App\Support\Refusal;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

test('two owners who remove each other at the same time leave one owner', function () {
    // The other connections see only data that is saved. The next test then gets a new database.
    DB::rollBack();
    RefreshDatabaseState::$migrated = false;
    $newOwner = fn (): User => User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $owner = $newOwner();

    foreach (range(1, 5) as $round) {
        $owners = [$owner, $newOwner()];

        // A refusal is correct. A deadlock in the database is not, and it comes back as a message here.
        $this->withoutExceptionHandling([Refusal::class, AuthorizationException::class]);
        $messages = sendTogether([
            fn () => $this->actingAs($owners[0])->delete("/team/{$owners[1]->id}"),
            fn () => $this->actingAs($owners[1])->delete("/team/{$owners[0]->id}"),
        ]);

        expect(implode(' ', array_keys($messages)))->not->toContain('SQLSTATE');

        $this->withExceptionHandling();
        $left = array_values(array_filter(
            $owners,
            fn (User $user): bool => $this->actingAs($user)->get('/history')->isOk(),
        ));
        expect($left)->toHaveCount(1);
        [$owner] = $left;
    }
});

test('two requests with the same new address at the same time make one member', function () {
    DB::rollBack();
    RefreshDatabaseState::$migrated = false;
    $location = LocationFactory::new()->createOne()->id;
    $rani = User::factory()->withRoles(Role::FrontDesk, $location)->createOne();

    foreach (range(1, 5) as $round) {
        $data = [
            'name' => 'Sari Utami',
            'email' => "sari{$round}@example.com",
            'phone' => '0812 5550 0188',
            'home_location_id' => $location,
        ];
        $signUp = fn () => $this->post('/register', [...$data, 'password' => 'a new password', 'consent' => PrivacyText::VERSION]);
        $add = fn () => $this->actingAs($rani)->post('/members', [...$data, 'language' => 'id']);

        $this->withoutExceptionHandling([Refusal::class, ValidationException::class]);
        $messages = implode(' ', array_keys(sendTogether([$signUp, $signUp, $add, $add])));
        $this->withExceptionHandling();

        expect($messages)->not->toContain('SQLSTATE');
        $found = $this->actingAs($rani)->get('/members?search='.$data['email'])->inertiaProps('members');
        expect($found)->toHaveCount(1);
    }
});
