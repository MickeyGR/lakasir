<?php

namespace App\Services\Tenants;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WipeMediaReferencesService
{
    public function handle(?int $companyId = null): array
    {
        return [
            'abouts.photo' => $this->clearColumn('abouts', 'photo', $companyId),
            'profiles.photo' => $this->clearColumn('profiles', 'photo', $companyId),
            'products.hero_images' => $this->clearColumn('products', 'hero_images', $companyId),
            'purchasings.image' => $this->clearColumn('purchasings', 'image', $companyId),
            'stock_opname_items.attachment' => $this->clearColumn('stock_opname_items', 'attachment', $companyId),
            'product_images' => $this->deleteAllRows('product_images', $companyId),
            'uploaded_files' => $this->deleteAllRows('uploaded_files', $companyId),
        ];
    }

    private function clearColumn(string $table, string $column, ?int $companyId): int
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return 0;
        }

        $query = DB::table($table)
            ->whereNotNull($column)
            ->where($column, '!=', '');

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        return $query->update([$column => null]);
    }

    private function deleteAllRows(string $table, ?int $companyId): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        $count = $query->count();

        if ($count === 0) {
            return 0;
        }

        $query->delete();

        return $count;
    }
}
