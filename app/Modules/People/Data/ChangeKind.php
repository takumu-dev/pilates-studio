<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

/**
 * What the history keeps. A later change of money, credits, rates or settings adds its case here
 * and its text on the page of the history.
 */
enum ChangeKind: string
{
    /** The values are {"roles": ["front_desk"], "locationIds": [2]}. */
    case Roles = 'roles';
    /** The values are {"locationId": 2, "taxName": "PBJT"}, with only the fields that changed. */
    case Location = 'location';
    /** The values are {"name": "Reformer Basic", "minutes": 50}. A new class type has no old values. */
    case ClassType = 'class_type';
}
