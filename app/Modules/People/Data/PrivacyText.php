<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

/**
 * The privacy text is in the language files, below people.privacy and people.consent. When its
 * meaning changes, add one to the version: each member then reads it and gives consent again.
 */
final class PrivacyText
{
    public const int VERSION = 1;
}
