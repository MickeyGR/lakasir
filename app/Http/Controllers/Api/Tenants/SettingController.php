<?php

namespace App\Http\Controllers\Api\Tenants;

use App\Http\Controllers\Controller;
use App\Models\Tenants\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    /**
     * @requestMediaType application/json
     *
     * @body array{key: "web_title", value: "My Awesome POS"}
     *
     * @response array{success: true, message: "success update setting"}
     */
    public function store(Request $request)
    {
        $this->validate($request, [
            'key' => [
                'required',
                'string',
                Rule::in(config('setting.key')),
                function ($attribute, $value, $fail) use ($request) {
                    if ($value == 'default_tax') {
                        if (! is_numeric($request->value)) {
                            $fail('The '.$attribute.' should be numeric.');

                            return;
                        }
                        if ($request->value < 0 || $request->value > 100) {
                            $fail('The '.$attribute.' should be between 0 and 100.');

                            return;
                        }
                    }
                    if (in_array($value, ['cash_drawer_enabled', 'secure_initial_price_enabled', 'secure_initial_price_using_pin'])) {
                        if (! is_bool($request->value)) {
                            $fail('The '.$attribute.' should be boolean.');

                            return;
                        }
                    }
                    if ($value == 'selling_method') {
                        if (! in_array($request->value, ['fifo', 'lifo', 'normal'])) {
                            $fail('The '.$attribute.' should be fifo or lifo.');

                            return;
                        }
                    }
                    if ($value === 'storefront_public_base_url' && filled($request->value)) {
                        if (! filter_var($request->value, FILTER_VALIDATE_URL)
                            || blank(parse_url($request->value, PHP_URL_SCHEME))
                            || blank(parse_url($request->value, PHP_URL_HOST))) {
                            $fail('The '.$attribute.' should be a valid absolute URL.');

                            return;
                        }
                    }
                },
            ],
            'value' => ['required'],
        ]);

        Setting::set($request->key, $request->value);

        return $this->buildResponse()
            ->setMessage('success update setting')
            ->present();
    }

    /**
     * @response array{
     *   success: true,
     *   data: array{
     *     currency: "IDR",
     *     selling_method: "fifo",
     *     cash_drawer_enabled: false,
     *     secure_initial_price_enabled: false,
     *     secure_initial_price_using_pin: false,
     *     minimum_stock_nofication: 0,
     *     default_tax: 0
     *   }
     * }
     */
    public function show(string $key)
    {
        if (! in_array($key, array_merge(config('setting.key'), ['all']))) {
            return $this->buildResponse()
                ->setMessage('key not found')
                ->setCode(404)
                ->present();
        }

        if ($key === 'all') {
            return $this->buildResponse()
                ->setData([
                    'currency' => Setting::get('currency', 'IDR'),
                    'selling_method' => Setting::get('selling_method', config('setting.selling_method')),
                    'cash_drawer_enabled' => (bool) Setting::get('cash_drawer_enabled', false),
                    'secure_initial_price_enabled' => (bool) Setting::get('secure_initial_price_enabled', false),
                    'secure_initial_price_using_pin' => (bool) Setting::get('secure_initial_price_using_pin', false),
                    'minimum_stock_nofication' => (float) Setting::get('minimum_stock_nofication', 0),
                    'default_tax' => (float) Setting::get('default_tax', 0),
                ])
                ->present();
        }

        $setting = Setting::get($key);

        return $this->buildResponse()
            ->setData([
                'key' => $key,
                'value' => $setting,
            ])
            ->present();
    }
}
