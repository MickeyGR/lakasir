<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Tenants\About;
use App\Models\Tenants\User;
use Illuminate\Validation\ValidationException;

class RegisterTenant
{
    public function __construct(private ProvisionCompany $provision) {}

    public function create(array $data): Company
    {
        $domain = strtolower((string) ($data['domain'] ?? ''));
        $shopName = (string) ($data['shop_name'] ?? $data['name'] ?? '');
        $email = strtolower((string) ($data['email'] ?? ''));

        $this->guardAgainstExistingResources($shopName, $domain, $email);

        $owner = User::create([
            'name' => $data['full_name'] ?? $shopName,
            'email' => $email,
            'password' => bcrypt((string) $data['password']),
        ]);

        $company = $this->provision->create([
            'name' => $shopName,
            'domain' => $domain,
            'owner' => $owner,
            'provisioned_by' => 'local',
        ]);

        About::updateOrCreate(
            ['company_id' => $company->id],
            [
                'shop_name' => $shopName,
                'shop_location' => $data['shop_location'] ?? null,
                'business_type' => $data['business_type'] ?? 'retail',
                'other_business_type' => $data['other_business_type'] ?? null,
            ],
        );

        return $company;
    }

    private function guardAgainstExistingResources(string $shopName, string $domain, string $email): void
    {
        if ($domain !== '' && Company::where('domain', $domain)->exists()) {
            throw ValidationException::withMessages([
                'domain' => ['This domain is already registered.'],
            ]);
        }

        if ($email !== '' && User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['This email is already registered.'],
            ]);
        }

        if ($shopName !== '' && Company::where('name', $shopName)->exists()) {
            throw ValidationException::withMessages([
                'domain' => ['This shop name is already registered.'],
            ]);
        }
    }
}
