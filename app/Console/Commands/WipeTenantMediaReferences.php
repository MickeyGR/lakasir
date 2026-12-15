<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Tenants\WipeMediaReferencesService;
use Illuminate\Console\Command;

class WipeTenantMediaReferences extends Command
{
    protected $signature = 'app:wipe-tenant-media-refs
        {company_ids?* : Company IDs to clean}
        {--all : Clean all companies}';

    protected $description = 'Remove all company database references to uploaded files and images';

    public function handle(WipeMediaReferencesService $service): int
    {
        $companies = $this->option('all')
            ? Company::query()->get()
            : Company::query()->whereIn('id', collect($this->argument('company_ids'))->filter()->values())->get();

        if ($companies->isEmpty()) {
            $this->error('No company was selected.');

            return self::FAILURE;
        }

        foreach ($companies as $company) {
            $this->line("Cleaning media references for company [{$company->id}]...");

            $results = $service->handle($company->id);

            foreach ($results as $label => $count) {
                $this->line("  - {$label}: {$count}");
            }
        }

        $this->info('Company media references wiped.');

        return self::SUCCESS;
    }
}
