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
        LocationFactory::new()->createOne([
            'name' => 'Dago',
            'address' => 'Jalan Contoh 2, Bandung',
            'invoice_code' => 'DGO',
        ]);
        $room = RoomFactory::new()->createOne([
            'location_id' => $location->id,
            'name' => 'Ruang Reformer',
            'rows' => 3,
            'columns' => 4,
        ]);

        foreach (range(1, 8) as $number) {
            SpotFactory::new()->createOne([
                'room_id' => $room->id,
                'label' => "R{$number}",
                'row' => intdiv($number - 1, 4) + 1,
                'column' => ($number - 1) % 4 + 1,
            ]);
        }

        foreach (['M1' => 1, 'M2' => 4] as $label => $column) {
            SpotFactory::new()->createOne([
                'room_id' => $room->id,
                'kind' => SpotKind::Mat,
                'label' => $label,
                'row' => 3,
                'column' => $column,
            ]);
        }
    }
}
