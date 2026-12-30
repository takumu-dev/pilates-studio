<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Fill the database with demo data.
     */
    public function run(): void
    {
        // Laravel keeps this list between two tests, but the second test has an empty database.
        self::$called = [];

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Each module has its own demo data, so that two modules can change at the same time
        // without a conflict. callOnce() starts a seeder that a different module needs only one time.
        foreach (array_filter(File::glob(__DIR__.'/Modules/*Seeder.php'), is_string(...)) as $file) {
            $this->callOnce(__NAMESPACE__.'\\Modules\\'.basename($file, '.php'));
        }
    }
}
