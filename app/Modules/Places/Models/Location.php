<?php

declare(strict_types=1);

namespace App\Modules\Places\Models;

use App\Modules\Places\Data\LocationData;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $address
 * @property string $time_zone
 * @property string $tax_name
 * @property int $tax_rate_percent
 */
#[Fillable(['name', 'address', 'time_zone', 'tax_name', 'tax_rate_percent'])]
final class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    public function toData(): LocationData
    {
        return new LocationData($this->id, $this->name, $this->time_zone);
    }
}
