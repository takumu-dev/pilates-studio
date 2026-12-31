<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\People\Models\ChangeFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
});

/**
 * @return list<array<string, mixed>>
 */
function changes(): array
{
    return test()->actingAs(test()->owner)->get('/history')->assertOk()->inertiaProps('changes');
}

test('the history keeps who changed a role, when, the old value and the new value', function () {
    $this->freezeSecond();
    $manager = User::factory()->withRoles(Role::Manager, $this->dago)->withTwoFactor()->createOne(['name' => 'Bima Santoso']);
    $nia = User::factory()->withRoles(Role::FrontDesk, $this->dago)->createOne(['name' => 'Nia Kartika']);

    $this->actingAs($manager)->put("/team/{$nia->id}", ['roles' => ['front_desk', 'instructor'], 'locations' => [$this->dago]]);
    $this->travel(1)->hours();
    $this->actingAs($this->owner)->put("/team/{$nia->id}", ['roles' => ['manager'], 'locations' => [$this->dago, $this->kemang]]);
    $this->travel(1)->hours();
    $this->actingAs($this->owner)->delete("/team/{$nia->id}");

    $changes = changes();
    expect($changes)->toHaveCount(3)
        ->and($changes[0])->toMatchArray([
            'kind' => 'roles',
            'changedAt' => now()->toJSON(),
            'changedBy' => 'Larasati Hadi',
            'person' => 'Nia Kartika',
            'oldValue' => ['roles' => ['manager'], 'locationIds' => [$this->kemang, $this->dago]],
            'newValue' => ['roles' => [], 'locationIds' => []],
        ])
        ->and($changes[1])->toMatchArray([
            'changedAt' => now()->subHour()->toJSON(),
            'oldValue' => ['roles' => ['front_desk', 'instructor'], 'locationIds' => [$this->dago]],
        ])
        ->and($changes[2])->toMatchArray(['changedBy' => 'Bima Santoso', 'oldValue' => ['roles' => ['front_desk'], 'locationIds' => [$this->dago]]]);
});

test('an invitation is in the history, and a form without a change is not', function () {
    $body = ['roles' => ['instructor'], 'locations' => [$this->kemang]];
    $this->actingAs($this->owner)->post('/team', [
        'name' => 'Dimas Prakoso', 'email' => 'dimas@example.com', 'phone' => '0812 5550 0175', ...$body,
    ]);
    $dimas = User::query()->where('email', 'dimas@example.com')->sole();
    $this->put("/team/{$dimas->id}", $body);

    expect(changes())->toHaveCount(1)
        ->and(changes()[0]['oldValue'])->toBe(['roles' => [], 'locationIds' => []]);
});

test('a refused change is not in the history', function () {
    $this->actingAs($this->owner)->delete("/team/{$this->owner->id}");

    expect(changes())->toBe([]);
});

test('a person in the history cannot delete the account', function () {
    $dimas = User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne();
    $this->actingAs($this->owner)->delete("/team/{$dimas->id}");

    $this->actingAs($dimas)->from('/settings/profile')->delete('/settings/profile', ['password' => 'password'])
        ->assertInertiaFlash('toast.type', 'error');
    expect(changes()[0]['person'])->toBe($dimas->name);
});

test('the history has pages', function () {
    ChangeFactory::new()->count(50)->create();
    expect($this->actingAs($this->owner)->get('/history')->inertiaProps('older'))->toBeNull();

    ChangeFactory::new()->create();

    $page = $this->actingAs($this->owner)->get('/history');
    expect($page->inertiaProps('changes'))->toHaveCount(50);

    $second = $this->get('/history?before='.$page->inertiaProps('older'));
    expect($second->inertiaProps('changes'))->toHaveCount(1)
        ->and($second->inertiaProps('older'))->toBeNull();
    $this->get('/history?before=x')->assertSessionHasErrors('before');
});
