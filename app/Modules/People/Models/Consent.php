<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use Carbon\CarbonImmutable;
use Database\Factories\Modules\People\Models\ConsentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Says that a person agreed to one version of the privacy text.
 *
 * @property int $id
 * @property int $person_id
 * @property int $privacy_version
 * @property CarbonImmutable $given_at
 */
#[Fillable(['person_id', 'privacy_version', 'given_at'])]
final class Consent extends Model
{
    /** @use HasFactory<ConsentFactory> */
    use HasFactory;

    #[\Override]
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'given_at' => 'immutable_datetime',
        ];
    }
}
