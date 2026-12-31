<?php

declare(strict_types=1);

namespace App\Modules\Places\Queries;

use App\Modules\Places\Data\SpotData;
use App\Modules\Places\Models\Spot;

/**
 * Also gives the removed spots, because old bookings keep them.
 */
final readonly class ListSpots
{
    /**
     * @param  list<int>  $spotIds
     * @return array<int, SpotData> the spot for each number
     */
    public function get(array $spotIds): array
    {
        $spots = [];

        foreach (Spot::query()->findMany($spotIds) as $spot) {
            $spots[$spot->id] = $spot->toData();
        }

        return $spots;
    }
}
