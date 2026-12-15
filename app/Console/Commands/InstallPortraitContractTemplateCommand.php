<?php

namespace App\Console\Commands;

use App\Models\ContractTemplate;
use App\Models\Site;
use App\Tenancy\ContractTemplatePresets;
use App\Tenancy\CurrentSite;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('contracts:install-portrait-template')]
#[Description('Add the Portrait Session Agreement template to every site if missing. Additive: never edits or replaces existing templates.')]
class InstallPortraitContractTemplateCommand extends Command
{
    public function handle(CurrentSite $currentSite): int
    {
        $preset = ContractTemplatePresets::portraitSession();
        $previous = $currentSite->get();

        try {
            foreach (Site::all() as $site) {
                $currentSite->set($site);

                if (ContractTemplate::query()->where('name', $preset['name'])->exists()) {
                    $this->line("Site {$site->id}: already present.");

                    continue;
                }

                $template = new ContractTemplate([
                    'name' => $preset['name'],
                    'title' => $preset['title'],
                    'description' => $preset['description'],
                    'body' => $preset['body'],
                    'is_default' => false,
                ]);
                $template->site_id = $site->id;
                $template->save();

                $this->info("Site {$site->id}: created template #{$template->id}.");
            }
        } finally {
            $currentSite->set($previous);
        }

        return self::SUCCESS;
    }
}
