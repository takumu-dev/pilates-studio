<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Modules\Places\Data\SpotKind;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Illuminate\Database\Seeder;

final class PlacesSeeder extends Seeder
{
    public function run(): void
    {
        $location = LocationFactory::new()->createOne([
            'name' => 'Kemang',
            'address' => 'Jalan Contoh 1, Jakarta Selatan',
            'invoice_code' => 'KMG',
        ]);
        $dago = LocationFactory::new()->createOne([
            'name' => 'Dago',
            'address' => 'Jalan Contoh 2, Bandung',
            'invoice_code' => 'DGO',
        ]);

        $this->room($location->id, 'Ruang Reformer', [
            ['R1', 'R2', 'R3', 'R4'],
            ['R5', 'R6', 'R7', 'R8'],
            ['M1', null, null, 'M2'],
        ]);
        $this->room($location->id, 'Ruang Matras', [
            ['M1', 'M2', 'M3', 'M4'],
            ['M5', 'M6', 'M7', 'M8'],
            ['M9', 'M10', 'M11', 'M12'],
        ]);
        $this->room($dago->id, 'Ruang Reformer', [
            ['R1', 'R2', 'R3'],
            ['R4', 'R5', 'R6'],
            ['M1', null, 'M2'],
        ]);
    }

    /**
     * @param  non-empty-list<non-empty-list<string|null>>  $map  the labels, row by row
     */
    private function room(int $locationId, string $name, array $map): void
    {
        $room = RoomFactory::new()->createOne([
            'location_id' => $locationId,
            'name' => $name,
            'rows' => count($map),
            'columns' => count($map[0]),
        ]);

        foreach ($map as $row => $labels) {
            foreach (array_filter($labels, is_string(...)) as $column => $label) {
                SpotFactory::new()->createOne([
                    'room_id' => $room->id,
                    'kind' => str_starts_with($label, 'R') ? SpotKind::Reformer : SpotKind::Mat,
                    'label' => $label,
                    'row' => $row + 1,
                    'column' => $column + 1,
                ]);
            }
        }
    }
}
