<?php

declare(strict_types=1);

namespace Database\Factories\Modules\People\Models;

use App\Models\User;
use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Models\Consent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consent>
 */
final class ConsentFactory extends Factory
{
    #[\Override]
    protected $model = Consent::class;

    /**
     * @return array<model-property<Consent>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'person_id' => User::factory(),
            'privacy_version' => PrivacyText::VERSION,
            'given_at' => now(),
        ];
    }
}
