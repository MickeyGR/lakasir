<?php

use App\Events\RecalculateEvent;
use App\Models\Tenants\Category;
use App\Models\Tenants\Product;
use App\Models\Tenants\User;
use Tests\RefreshDatabaseWithTenant;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithTenant::class);

test('updating the selling price keeps the new price after a recalculation', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'initial_price' => 8000,
        'selling_price' => 15000,
        'stock' => 10,
    ]);

    actingAs(User::first())->putJson("/api/master/product/{$product->id}", [
        'name' => $product->name,
        'category' => $category->id,
        'initial_price' => 8000,
        'selling_price' => 22000,
        'stock' => 10,
        'type' => 'product',
        'is_non_stock' => false,
    ])->assertOk();

    RecalculateEvent::dispatch(Product::find($product->id), []);

    expect((float) $product->fresh()->selling_price)->toBe(22000.0);
});
