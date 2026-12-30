<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use Database\Factories\Modules\People\Models\OwnLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A location where a person of the team works.
 *
 * @property int $id
 * @property int $person_id
 * @property int $location_id
 */
#[Fillable(['person_id', 'location_id'])]
final class OwnLocation extends Model
{
    /** @use HasFactory<OwnLocationFactory> */
    use HasFactory;
}
