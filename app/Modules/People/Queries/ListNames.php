<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;

/**
 * Other modules store only the number of a person, and ask here for the names of a page.
 */
final readonly class ListNames
{
    /**
     * @param  list<int>  $personIds
     * @return array<int, string> the name for each number
     */
    public function get(array $personIds): array
    {
        $names = [];

        foreach (User::query()->whereIn('id', $personIds)->get() as $person) {
            $names[$person->id] = $person->name;
        }

        return $names;
    }
}
