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
    /** The values are {"cancelHours": 12, "daysAhead": 30}. */
    case BookingSettings = 'booking_settings';
    /** The values are all terms of the product, for example {"name": "10 Kelas", "price": 2250000}. */
    case Product = 'product';
    /** The values are {"name": "10 Kelas", "isOnSale": false}. */
    case ProductSale = 'product_sale';
    /** The new value is {"invoice": "KMG-2027-0001", "product": "10 Kelas", "total": 2250000, "locationId": 1}. */
    case Sale = 'sale';
    /** The new value is {"invoice": "KMG-2027-0001", "amount": 2250000, "method": "front_desk", "receivedOn": "2027-01-02"}. */
    case Payment = 'payment';
}
