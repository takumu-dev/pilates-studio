<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Models\User;
use App\Modules\People\Actions\ChangeRoles;
use App\Modules\People\Data\Role;
use App\Modules\Places\Queries\ListLocations;
use App\Support\Refusal;
use Illuminate\Database\Seeder;

final class PeopleSeeder extends Seeder
{
    /**
     * The demo owner and the demo manager use this key for the two-factor sign-in.
     */
    public const string TWO_FACTOR_KEY = 'JBSWY3DPEHPK3PXP';

    /**
     * @throws Refusal
     */
    public function run(ChangeRoles $changeRoles): void
    {
        $this->callOnce(PlacesSeeder::class);

        [$kemang, $dago] = array_column(resolve(ListLocations::class)->get(), 'id');
        $person = fn (string $name, string $phone): array => [
            'name' => $name,
            'email' => strtolower(explode(' ', $name)[0]).'@example.com',
            'phone' => $phone,
        ];

        $larasati = User::factory()->withRoles(Role::Owner)->withTwoFactor(self::TWO_FACTOR_KEY)
            ->createOne($person('Larasati Hadi', '0812 5550 0101'));
        User::factory()->withRoles(Role::Manager, $kemang)->withTwoFactor(self::TWO_FACTOR_KEY)
            ->createOne($person('Bima Santoso', '0812 5550 0104'));
        $nia = User::factory()->withRoles(Role::FrontDesk, $dago)->createOne($person('Nia Kartika', '0812 5550 0112'));
        User::factory()->withRoles(Role::FrontDesk, $kemang)->createOne($person('Rani Wijaya', '0812 5550 0123'));
        User::factory()->withRoles(Role::FrontDesk, $dago)->createOne($person('Tari Nugraha', '0812 5550 0131'));
        User::factory()->withRoles(Role::Instructor, $kemang, $dago)->createOne($person('Ayu Lestari', '0812 5550 0142'));
        User::factory()->withRoles(Role::Instructor, $kemang, $dago)->createOne($person('Bagas Pratama', '0812 5550 0156'));
        User::factory()->withRoles([Role::FrontDesk, Role::Instructor], $kemang, $dago)
            ->createOne($person('Citra Wulandari', '0812 5550 0168'));
        User::factory()->withRoles(Role::Instructor, $kemang)->invited()
            ->createOne($person('Dimas Prakoso', '0812 5550 0175'));

        // The history starts with one change.
        $changeRoles->handle($larasati->id, $nia->id, [Role::Manager], [$dago]);
    }
}
