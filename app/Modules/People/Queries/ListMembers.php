<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\RoleAssignment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds members of all locations by the name, the email address or the phone number.
 */
final readonly class ListMembers
{
    public const int LIMIT = 50;

    /**
     * @return list<MemberData> one more than the limit when there are other members
     */
    public function get(string $search): array
    {
        $words = array_filter(explode(' ', $search), fn (string $word): bool => trim($word) !== '');
        $phone = $this->phoneDigits($search);

        $members = User::query()
            ->whereIn('id', RoleAssignment::query()->where('role', Role::Member)->select('person_id'))
            ->when($words !== [], fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where(function (Builder $query) use ($words): void {
                        foreach ($words as $word) {
                            $query->whereLike('name', $this->contains($word));
                        }
                    })
                    ->orWhereLike('email', $this->contains(trim($search)))
                    ->when($phone !== null, fn (Builder $query) => $query
                        ->orWhereRaw("regexp_replace(phone, '[^0-9]', '', 'g') like ?", ["%{$phone}%"])),
            ))
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::LIMIT + 1)
            ->get();

        return array_values($members->map(fn (User $user): MemberData => new MemberData(
            $user->id,
            $user->name,
            $user->email,
            $user->phone,
            $user->home_location_id,
            $user->hasVerifiedEmail(),
        ))->all());
    }

    /**
     * The characters % and _ have a meaning for the database, and a user can type them.
     */
    private function contains(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }

    /**
     * 0812 5550 0142 and +62 812 5550 0142 are the same number, so the start is not in the search.
     */
    private function phoneDigits(string $search): ?string
    {
        if (preg_match('/^[+0-9 ().-]+$/', trim($search)) !== 1) {
            return null;
        }

        $digits = (string) preg_replace('/[^0-9]/', '', $search);
        $isWithCountry = str_starts_with(trim($search), '+62') || (str_starts_with($digits, '62') && strlen($digits) > 9);
        $digits = $isWithCountry ? substr($digits, 2) : $digits;

        return strlen($digits) < 3 ? null : preg_replace('/^0(?=8)/', '', $digits);
    }
}
