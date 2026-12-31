<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\ConsentValidationRules;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Modules\People\Actions\JoinAsMember;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

final class CreateNewUser implements CreatesNewUsers
{
    use ConsentValidationRules, PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly JoinAsMember $joinAsMember) {}

    /**
     * Makes the account of a member. The page sends the data and the consent together, so the
     * application has no data of a person who did not agree.
     *
     * @param  array<mixed>  $input
     */
    #[\Override]
    public function create(array $input): User
    {
        $data = new ValidatedInput(Validator::make($input, [
            ...$this->profileRules(),
            'phone' => ['required', ...$this->phoneRules()],
            'home_location_id' => $this->homeLocationRules(),
            'password' => $this->passwordRules(isTypedTwice: false),
            'consent' => $this->consentRules(),
        ])->validate());

        try {
            return DB::transaction(function () use ($data): User {
                $user = User::query()->create([
                    'name' => $data->string('name')->value(),
                    'email' => $data->string('email')->value(),
                    'phone' => $data->string('phone')->value(),
                    'language' => app()->getLocale(),
                    'password' => $data->string('password')->value(),
                ]);
                $this->joinAsMember->handle($user->id, $data->integer('home_location_id'));

                return $user->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            // A different request made an account with this address at the same time.
            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => Lang::string('auth.email')]),
            ]);
        }
    }
}
