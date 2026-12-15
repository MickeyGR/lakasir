<?php

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.central_domain' => 'localhost.com']);
});

it('returns a validation error when the shop domain already exists', function () {
    Company::create([
        'name' => 'Existing Store',
        'domain' => 'orphanstore.localhost.com',
    ]);

    $response = postJson('/api/domain/register', [
        'domain' => 'orphanstore.localhost.com',
        'email' => 'owner@orphanstore.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'business_type' => 'fnb',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['domain']);
});
