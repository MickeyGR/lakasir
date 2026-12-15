<?php

use App\Livewire\Forms\Auth\RegisterTenantForm;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.central_domain' => 'localhost.com']);
});

it('shows a form error instead of crashing when the shop domain already exists', function () {
    Company::create([
        'name' => 'Existing Store',
        'domain' => 'orphanstoreweb.localhost.com',
    ]);

    get('/auth/register')
        ->assertSeeLivewire(RegisterTenantForm::class);

    livewire(RegisterTenantForm::class)
        ->fillForm([
            'full_name' => 'Owner Test',
            'email' => 'owner@orphanstoreweb.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'shop_name' => 'Orphan Store Web',
            'business_type' => 'fnb',
            'domain' => 'orphanstoreweb',
        ])
        ->call('create')
        ->assertHasFormErrors(['domain']);
});
