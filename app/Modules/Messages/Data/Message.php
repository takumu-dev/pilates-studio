<?php

declare(strict_types=1);

namespace App\Modules\Messages\Data;

/**
 * What one email says. The queue keeps it until the email goes out.
 */
interface Message
{
    public function kind(): MessageKind;

    /**
     * The values in the texts. The language of the reader is set at this time, so a day or a time can
     * be in this language. A value must not have text that a visitor or a member typed: a link in this
     * text works in the email.
     *
     * @return array<string, string|int>
     */
    public function values(): array;

    /**
     * The address behind the button.
     */
    public function link(): string;

    /**
     * Asks at the time of sending, which can be hours later. If the answer is no, the email does not go out.
     */
    public function isUseful(string $address): bool;
}
