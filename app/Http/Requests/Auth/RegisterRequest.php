<?php

namespace App\Http\Requests\Auth;

use App\Enums\ShopType;
use App\Services\RegisterTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisterRequest extends FormRequest
{
    public function __construct(public ?RegisterTenant $registerTenant = null)
    {
        $this->registerTenant ??= app(RegisterTenant::class);
    }

    public function rules(): array
    {
        $input = strtolower((string) $this->domain);
        $central = trim((string) (config('app.central_domain') ?: (parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost')), '.');
        $domain = str_contains($input, '.') ? $input : $input.'.'.$central;

        $this->merge([
            'name' => strtolower(explode('.', $input)[0]),
            'domain' => $domain,
            'shop_name' => $this->shop_name ?? $this->full_name ?? strtolower(explode('.', $input)[0]),
        ]);

        return [
            'domain' => ['required', 'string', 'max:255', Rule::unique('companies', 'domain')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'shop_name' => ['nullable', 'string', 'max:255'],
            'shop_location' => ['nullable', 'string', 'max:255'],
            'business_type' => ['required', Rule::in(array_column(ShopType::cases(), 'value'))],
            'other_business_type' => ['required_if:business_type,other'],
        ];
    }

    public function register()
    {
        try {
            return $this->registerTenant->create($this->validated());
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'domain' => ['Tenant could not be created right now. Please choose another domain or contact support if this store already exists.'],
            ]);
        }
    }
}
