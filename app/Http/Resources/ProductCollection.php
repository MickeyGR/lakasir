<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property bool $show_in_storefront
 */
class ProductCollection extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'category' => $this->category,
            'category_id' => $this->category?->id,
            'initial_price' => $this->initial_price,
            'selling_price' => $this->selling_price,
            'type' => $this->type,
            'unit' => $this->unit,
            'stock' => $this->stock,
            'is_non_stock' => (bool) $this->is_non_stock,
            'hero_images' => $this->hero_images_url,
            'sku' => $this->sku,
            'barcode' => $this->barcodes()->primary()->active()->value('code'),
            'show' => $this->show,
            'show_in_storefront' => $this->show_in_storefront,
            'stocks' => $this->whenLoaded('stocks'),
        ];
    }
}
