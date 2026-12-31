<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Support\Language;
use Database\Factories\Modules\People\Models\ConsentFactory;
use Database\Factories\Modules\People\Models\OwnLocationFactory;
use Database\Factories\Modules\People\Models\RoleAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<model-property<User>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'language' => Language::Indonesian,
            'password' => self::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Each account is a member who gave consent, unless the test selects something different.
     */
    #[\Override]
    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            RoleAssignmentFactory::new()->createOne(['person_id' => $user->id, 'role' => Role::Member]);
            ConsentFactory::new()->createOne(['person_id' => $user->id]);
        });
    }

    public function withoutConsent(): static
    {
        return $this->afterCreating(function (User $user): void {
            ConsentFactory::new()->newModel()->newQuery()->where('person_id', $user->id)->delete();
        });
    }

    /**
     * Only these roles, at these locations.
     *
     * @param  Role|list<Role>  $roles
     */
    public function withRoles(Role|array $roles, int ...$locationIds): static
    {
        return $this->afterCreating(function (User $user) use ($roles, $locationIds): void {
            RoleAssignmentFactory::new()->newModel()->newQuery()->where('person_id', $user->id)->delete();

            foreach (Arr::wrap($roles) as $role) {
                RoleAssignmentFactory::new()->createOne(['person_id' => $user->id, 'role' => $role]);
            }

            foreach ($locationIds as $locationId) {
                OwnLocationFactory::new()->createOne(['person_id' => $user->id, 'location_id' => $locationId]);
            }
        });
    }

    /**
     * The person did not accept the invitation yet.
     */
    public function invited(): static
    {
        return $this->withoutConsent()->state(fn (array $attributes) => [
            'email_verified_at' => null,
            'password' => null,
            'invited_at' => now(),
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(string $key = 'secret'): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt($key),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
