<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Sales\Actions\SaveProduct;
use App\Modules\Sales\Actions\SetProductSale;
use App\Modules\Sales\Data\ProductData;
use App\Modules\Sales\Queries\ListProducts;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class ProductController extends Controller
{
    public function __construct(
        private readonly ListProducts $listProducts,
        private readonly ListLocations $listLocations,
    ) {}

    public function index(): Response
    {
        return Inertia::render('sales/Products', [
            'products' => $this->listProducts->get(),
            'locations' => $this->listLocations->get(),
        ]);
    }

    public function create(): Response|RedirectResponse
    {
        $locations = $this->listLocations->get();

        // In a new studio, the owner first makes a location. That page says so.
        if ($locations === []) {
            return to_route('locations.index');
        }

        return Inertia::render('sales/ProductForm', [
            'product' => null,
            'locations' => $locations,
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(ProductRequest $request, #[CurrentUser] User $user, SaveProduct $saveProduct): RedirectResponse
    {
        $saveProduct->handle($user->id, null, $request->details());

        return $this->toProducts(Lang::string('sales.products.added'));
    }

    public function edit(int $product): Response
    {
        return Inertia::render('sales/ProductForm', [
            'product' => array_find($this->listProducts->get(), fn (ProductData $data): bool => $data->id === $product) ?? abort(404),
            'locations' => $this->listLocations->get(),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function update(int $product, ProductRequest $request, #[CurrentUser] User $user, SaveProduct $saveProduct): RedirectResponse
    {
        $saveProduct->handle($user->id, $product, $request->details());

        return $this->toProducts(Lang::string('sales.products.changed'));
    }

    public function resume(int $product, #[CurrentUser] User $user, SetProductSale $setProductSale): RedirectResponse
    {
        $setProductSale->handle($user->id, $product, isOnSale: true);

        return $this->toProducts(Lang::string('sales.products.resumed'));
    }

    public function stop(int $product, #[CurrentUser] User $user, SetProductSale $setProductSale): RedirectResponse
    {
        $setProductSale->handle($user->id, $product, isOnSale: false);

        return $this->toProducts(Lang::string('sales.products.stopped'));
    }

    private function toProducts(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('products.index');
    }
}
