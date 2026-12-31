<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Modules\Places\Data\LocationWithRooms;
use App\Support\LocalDay;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

/**
 * The location and the day are in the address, for example /schedule?location=1&day=2027-01-05. A
 * wrong address opens the page of today.
 */
final class ScheduleRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @param  list<LocationWithRooms>  $locations
     * @param  int|null  $usualId  the location for an address without a location
     * @return LocationWithRooms|null null when there is no location
     */
    public function location(array $locations, ?int $usualId = null): ?LocationWithRooms
    {
        $find = fn (?int $id): ?LocationWithRooms => array_find(
            $locations,
            fn (LocationWithRooms $location): bool => $location->id === $id,
        );

        return $find($this->integer('location')) ?? $find($usualId) ?? $locations[0] ?? null;
    }

    public function day(): ?LocalDay
    {
        $day = $this->query('day');

        // PostgreSQL and PHP cannot read all the days around the years 0 and 9999.
        if (! is_string($day) || ! str_starts_with($day, '20')) {
            return null;
        }

        try {
            return LocalDay::fromString($day);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
