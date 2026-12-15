<?php

namespace App\Http\Requests\Tenants\Master;

use App\Features\ProductExpired;
use App\Features\ProductStock;
use App\Models\Tenants\Barcode;
use App\Models\Tenants\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        $hasStorefrontVisibility = $this->has('show_in_storefront');

        if ($this->method() == 'DELETE') {
            return [];
        }

        if (! feature(ProductStock::class)) {
            $this->merge([
                'is_non_stock' => true,
            ]);
        }

        if (! $this->isMethod('put') && ! $hasStorefrontVisibility) {
            $this->merge([
                'show_in_storefront' => true,
            ]);
        }

        if ($this->get('is_non_stock', false)) {
            $this->merge([
                'stock' => 0,
            ]);
        }

        if ($this->method() == 'PUT') {
            $product = Product::findorfail($this->route('product'));
            $this->merge([
                'sku' => $this->filled('sku') ? $this->sku : $product->sku,
                'barcode' => $this->filled('barcode') ? $this->barcode : $product->barcodes()->primary()->active()->value('code'),
                'name' => $this->filled('name') ? $this->name : $product->name,
                'description' => $this->has('description') ? $this->description : $product->description,
                'category' => $this->filled('category') ? $this->category : $product->category_id,
                'stock' => $this->filled('stock') ? $this->stock : $product->stock,
                'initial_price' => $this->filled('initial_price') ? $this->initial_price : $product->initial_price,
                'selling_price' => $this->filled('selling_price') ? $this->selling_price : $product->selling_price,
                'type' => $this->filled('type') ? $this->type : $product->type,
                'hero_images_uploaded_file_id' => $this->filled('hero_images_uploaded_file_id') ? $this->hero_images_uploaded_file_id : null,
                'is_non_stock' => $this->filled('is_non_stock') ? $this->is_non_stock : $product->is_non_stock,
                'show_in_storefront' => $hasStorefrontVisibility
                    ? $this->boolean('show_in_storefront')
                    : $product->show_in_storefront,
            ]);
        }

        return [
            'sku' => [Rule::unique(Product::class)->ignore($this->route('product'))],
            'barcode' => ['nullable', 'min:3', function ($attribute, $value, $fail) {
                if ($value) {
                    $query = Barcode::where('code', $value);
                    if ($this->method() == 'PUT') {
                        $product = Product::findorfail($this->route('product'));
                        $query->where('product_id', '!=', $product->id);
                    }
                    if ($query->exists()) {
                        $fail('The barcode has already been taken.');
                    }
                }
            }],
            'name' => ['required', 'min:3'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['required'],
            'stock' => ['numeric', Rule::requiredIf(! $this->is_non_stock)],
            'initial_price' => ['numeric', 'required', 'lte:selling_price'],
            'selling_price' => ['numeric', 'required', 'gte:initial_price'],
            'type' => [Rule::in('product', 'service'), 'required'],
            'hero_images_uploaded_file_id' => ['nullable', 'integer', 'exists:uploaded_files,id'],
            'is_non_stock' => ['boolean', 'required'],
            'show_in_storefront' => ['boolean', 'required'],
            'expired' => [
                Rule::requiredIf(function () {
                    return feature(ProductExpired::class) && $this->method() == 'POST';
                }),
                $this->method() == 'POST' ? [
                    'date',
                    'after_or_equal:now',
                ] : [],
            ],
        ];
    }
}
