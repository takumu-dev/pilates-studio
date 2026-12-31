<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\FindMember;
use App\Modules\People\Queries\ListMembers;
use App\Modules\People\Queries\ListNames;
use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Sales\Actions\SellProduct;
use App\Modules\Sales\Queries\FindInvoice;
use App\Modules\Sales\Queries\ListInvoices;
use App\Modules\Sales\Queries\ListSaleOffers;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class SaleController extends Controller
{
    public function __construct(
        private readonly FindAccess $findAccess,
        private readonly FindMember $findMember,
        private readonly FindInvoice $findInvoice,
        private readonly ListLocations $listLocations,
    ) {}

    public function index(Request $request, #[CurrentUser] User $user, ListInvoices $listInvoices, ListNames $listNames): Response
    {
        $request->validate(['before' => ['nullable', 'integer', 'min:1', 'max_digits:18']]);

        $invoices = $listInvoices->get(
            array_column($this->ownLocations($user), 'id'),
            $request->filled('before') ? $request->integer('before') : null,
        );
        $page = array_slice($invoices, 0, ListInvoices::PAGE_SIZE);

        return Inertia::render('sales/Sales', [
            'invoices' => $page,
            'older' => count($invoices) > count($page) ? array_last($page)?->id : null,
            'members' => $listNames->get(array_column($page, 'memberId')),
            'locations' => $this->listLocations->get(),
        ]);
    }

    public function members(Request $request, ListMembers $listMembers): Response
    {
        $search = $request->string('search')->trim()->limit(100, '')->value();

        return Inertia::render('sales/ChooseMember', [
            'search' => $search,
            'members' => $search === '' ? [] : $listMembers->get($search),
        ]);
    }

    public function create(
        int $person,
        Request $request,
        #[CurrentUser] User $user,
        FindLocation $findLocation,
        ListSaleOffers $listSaleOffers,
    ): Response|RedirectResponse {
        $member = $this->member($person);
        $own = $this->ownLocations($user);
        $location = array_find($own, fn (LocationData $location): bool => $location->id === $request->integer('location'))
            ?? $own[0] ?? null;

        // Only an owner has no location, in a new studio. That page says to make the first one.
        if ($location === null) {
            return to_route('locations.index');
        }

        $details = $findLocation->get($location->id);

        return Inertia::render('sales/SellProduct', [
            'member' => $member,
            'locations' => $this->listLocations->get(),
            'ownLocations' => $own,
            'location' => ['id' => $location->id, 'taxName' => $details->taxName, 'taxRatePercent' => $details->taxRatePercent],
            'offers' => $listSaleOffers->get($location->id),
            'saleKey' => Str::uuid()->toString(),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(int $person, SellProductRequest $request, #[CurrentUser] User $user, SellProduct $sellProduct): RedirectResponse
    {
        $invoiceId = $sellProduct->handle(
            $user->id,
            $this->member($person)->id,
            $request->integer('product'),
            $request->integer('location'),
            $request->string('terms')->value(),
            $request->string('sale_key')->value(),
        );

        return to_route('sales.show', $invoiceId);
    }

    public function show(int $invoice, #[CurrentUser] User $user): Response
    {
        $invoiceData = $this->findInvoice->get($invoice);
        abort_unless($this->findAccess->get($user->id)->may(Permission::Sell, $invoiceData->locationId), 404);

        return Inertia::render('sales/SaleDone', [
            'invoice' => $invoiceData,
            'member' => $this->member($invoiceData->memberId),
            'locations' => $this->listLocations->get(),
        ]);
    }

    private function member(int $personId): MemberData
    {
        return $this->findMember->get($personId) ?? abort(404);
    }

    /**
     * @return list<LocationData>
     */
    private function ownLocations(User $user): array
    {
        $access = $this->findAccess->get($user->id);

        return array_values(array_filter(
            $this->listLocations->get(),
            fn (LocationData $location): bool => $access->may(Permission::Sell, $location->id),
        ));
    }
}
