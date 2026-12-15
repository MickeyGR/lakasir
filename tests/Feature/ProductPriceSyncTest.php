<?php

use App\Events\RecalculateEvent;
use App\Filament\Tenant\Resources\ProductResource\Pages\EditProduct;
use App\Models\Tenants\Product;
use App\Models\Tenants\Setting;
use App\Models\Tenants\Stock;
use App\Models\Tenants\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\RefreshDatabaseWithTenant;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithTenant::class);

afterEach(function () {
    Filament::setCurrentPanel(null);
});

function createStockForPriceSync(Product $product, array $attributes = []): Stock
{
    return Stock::create(array_merge([
        'product_id' => $product->id,
        'stock' => 3,
        'init_stock' => 3,
        'initial_price' => 10000,
        'selling_price' => 15000,
        'type' => 'in',
        'date' => now()->toDateString(),
        'is_ready' => true,
    ], $attributes));
}

it('syncs prices only for available incoming stock when the product price is updated via the API', function () {
    $product = Product::factory()->create([
        'stock' => 5,
        'initial_price' => 10000,
        'selling_price' => 15000,
    ]);

    $initialLot = $product->stocks()->where('stock', '>', 0)->firstOrFail();
    $availableLot = createStockForPriceSync($product);
    $exhaustedLot = createStockForPriceSync($product, ['stock' => 0, 'init_stock' => 5]);
    $otherTypeLot = createStockForPriceSync($product, ['type' => 'manufacture']);
    $notReadyLot = createStockForPriceSync($product, ['is_ready' => false]);

    actingAs(User::first())->putJson("/api/master/product/{$product->id}", [
        'name' => $product->name,
        'category' => $product->category_id,
        'stock' => $product->stock,
        'initial_price' => 12000,
        'selling_price' => 18000,
        'type' => 'product',
        'is_non_stock' => false,
        'show_in_storefront' => true,
    ])->assertOk();

    expect((float) $product->fresh()->initial_price)->toBe(12000.0)
        ->and((float) $product->fresh()->selling_price)->toBe(18000.0);

    foreach ([$initialLot, $availableLot] as $lot) {
        expect((float) $lot->fresh()->initial_price)->toBe(12000.0)
            ->and((float) $lot->fresh()->selling_price)->toBe(18000.0);
    }

    foreach ([$exhaustedLot, $otherTypeLot, $notReadyLot] as $lot) {
        expect((float) $lot->fresh()->initial_price)->toBe(10000.0)
            ->and((float) $lot->fresh()->selling_price)->toBe(15000.0);
    }
});

it('syncs available incoming stock prices when the product is edited in Filament', function () {
    $product = Product::factory()->create([
        'stock' => 5,
        'initial_price' => 10000,
        'selling_price' => 15000,
    ]);

    $initialLot = $product->stocks()->where('stock', '>', 0)->firstOrFail();
    $availableLot = createStockForPriceSync($product);
    $exhaustedLot = createStockForPriceSync($product, ['stock' => 0, 'init_stock' => 5]);

    actingAs(User::first());
    Filament::setCurrentPanel(Filament::getPanel('tenant'));

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm([
            'initial_price' => 12000,
            'selling_price' => 18000,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    foreach ([$initialLot, $availableLot] as $lot) {
        expect((float) $lot->fresh()->initial_price)->toBe(12000.0)
            ->and((float) $lot->fresh()->selling_price)->toBe(18000.0);
    }

    expect((float) $exhaustedLot->fresh()->initial_price)->toBe(10000.0)
        ->and((float) $exhaustedLot->fresh()->selling_price)->toBe(15000.0);
});

it('does not restore the old price from an exhausted batch when recalculating in normal mode', function () {
    Cache::clear();
    Setting::set('selling_method', 'normal');

    $product = Product::factory()->create([
        'stock' => 5,
        'initial_price' => 10000,
        'selling_price' => 15000,
    ]);

    $exhaustedLot = createStockForPriceSync($product, [
        'stock' => 0,
        'init_stock' => 5,
        'date' => now()->subDay()->toDateString(),
    ]);

    $product->update([
        'initial_price' => 12000,
        'selling_price' => 18000,
    ]);
    $product->syncStockPrices();

    RecalculateEvent::dispatch(Product::whereKey($product->id)->get(), []);

    expect((float) $product->fresh()->selling_price)->toBe(18000.0)
        ->and((float) $product->fresh()->initial_price)->toBe(12000.0)
        ->and((float) $exhaustedLot->fresh()->selling_price)->toBe(15000.0);
});
