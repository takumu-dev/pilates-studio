<?php

declare(strict_types=1);

namespace App\Modules\Places\Models;

use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Data\LocationDetails;
use App\Modules\Places\Data\TimeZone;
use App\Support\LocalDay;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $address
 * @property TimeZone $time_zone
 * @property string $tax_name
 * @property int $tax_rate_percent
 * @property string $invoice_code
 * @property int $version
 * @property-read Collection<int, Room> $rooms
 */
#[Fillable(['name', 'address', 'time_zone', 'tax_name', 'tax_rate_percent', 'invoice_code', 'version'])]
final class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    public function toData(): LocationData
    {
        return new LocationData($this->id, $this->name, $this->time_zone->value);
    }

    /**
     * @return HasMany<Room, $this>
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('id');
    }

    public function fillDetails(LocationDetails $details): self
    {
        return $this->fill([
            'name' => $details->name,
            'address' => $details->address,
            'time_zone' => $details->timeZone,
            'tax_name' => $details->taxName,
            'tax_rate_percent' => $details->taxRatePercent,
            'invoice_code' => $details->invoiceCode,
        ]);
    }

    public function toDetails(): LocationDetails
    {
        return new LocationDetails(
            $this->name,
            $this->address,
            $this->time_zone,
            $this->tax_name,
            $this->tax_rate_percent,
            $this->invoice_code,
            $this->version,
        );
    }

    public function localDay(CarbonImmutable $time): LocalDay
    {
        return LocalDay::fromString($time->setTimezone($this->time_zone->value)->format('Y-m-d'));
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'time_zone' => TimeZone::class,
        ];
    }
}
