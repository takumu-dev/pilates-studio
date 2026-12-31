<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

final readonly class ClassTypeDetails
{
    /**
     * @param  int  $minutes  the usual length. Staff can change the length of one session.
     */
    public function __construct(
        public string $name,
        public int $minutes,
    ) {}

    /**
     * @return array{name: string, minutes: int}
     */
    public function toArray(): array
    {
        return ['name' => $this->name, 'minutes' => $this->minutes];
    }
}
