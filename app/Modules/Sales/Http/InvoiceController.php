<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Payments\Data\PaymentData;
use App\Modules\Payments\Queries\ListPayments;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\ListNames;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Sales\Queries\FindInvoice;
use App\Modules\Sales\Queries\ListMemberInvoices;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

final class InvoiceController extends Controller
{
    public function index(#[CurrentUser] User $member, ListMemberInvoices $listMemberInvoices): Response
    {
        return Inertia::render('sales/MyInvoices', ['invoices' => $listMemberInvoices->get($member->id)]);
    }

    /**
     * An invoice that the user cannot see does not exist for this user.
     */
    public function show(
        int $invoice,
        #[CurrentUser] User $user,
        FindInvoice $findInvoice,
        FindAccess $findAccess,
        FindLocation $findLocation,
        ListPayments $listPayments,
        ListNames $listNames,
    ): Response {
        $data = $findInvoice->get($invoice);
        $isStaff = $findAccess->get($user->id)->may(Permission::Sell, $data->locationId);
        abort_unless($isStaff || $data->memberId === $user->id, 404);

        $location = $findLocation->get($data->locationId);
        $payments = $listPayments->get($data->id);
        $names = $listNames->get([
            $data->memberId,
            ...array_filter(array_map(fn (PaymentData $payment): ?int => $payment->recordedById, $payments), is_int(...)),
        ]);

        return Inertia::render('sales/Invoice', [
            'invoice' => $data,
            'member' => $names[$data->memberId] ?? '',
            'location' => ['name' => $location->name, 'address' => $location->address, 'timeZone' => $location->timeZone],
            'payments' => array_map(fn (PaymentData $payment): array => [
                'amount' => $payment->amount,
                'method' => $payment->method,
                'receivedOn' => $payment->receivedOn,
                'recordedAt' => $payment->recordedAt,
                // Only the staff sees who recorded a payment.
                'recordedBy' => $isStaff && $payment->recordedById !== null ? $names[$payment->recordedById] ?? null : null,
            ], $payments),
            'isStaff' => $isStaff,
        ]);
    }
}
