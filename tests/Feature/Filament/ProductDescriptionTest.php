<?php

use App\Filament\Tenant\Resources\ProductResource\Pages\EditProduct;
use App\Models\Tenants\Category;
use App\Models\Tenants\Product;
use App\Models\Tenants\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\RefreshDatabaseWithTenant;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithTenant::class);

afterEach(function () {
    Filament::setCurrentPanel(null);
});

test('product edit form saves the description', function () {
    actingAs(User::first());
    Filament::setCurrentPanel(Filament::getPanel('tenant'));

    $product = Product::factory()->create([
        'category_id' => Category::factory()->create()->id,
        'name' => 'Producto con descripción en Filament',
        'description' => 'Descripción anterior',
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertFormFieldExists('description')
        ->fillForm([
            'description' => "Batería original Lenovo.\nIncluye cargador y garantía de 6 meses.",
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->refresh()->description)
        ->toBe("Batería original Lenovo.\nIncluye cargador y garantía de 6 meses.");
});
