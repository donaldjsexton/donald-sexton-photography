<?php

namespace App\Console\Commands;

use App\Services\Retention\LeadRetention;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('leads:erase {email : Person who asked for deletion}
    {--confirm : Actually delete (otherwise this only shows what would go)}
')]
#[Description('Honour a data-deletion request: remove a person\'s leads, quiz entries and contact. Run within 30 days of confirming identity.')]
class LeadsEraseCommand extends Command
{
    public function handle(LeadRetention $retention): int
    {
        $dry = ! $this->option('confirm');
        $r = $retention->erase((string) $this->argument('email'), $dry);

        $this->table([$dry ? 'Would delete' : 'Deleted', 'Count'], [
            ['Inquiries', $r['inquiries']], ['Quiz entries', $r['quiz_leads']], ['Contacts', $r['contacts']],
        ]);
        if ($r['retained_client']) {
            $this->warn('This person is a client. Client, contract and invoice records are kept for 7 years (tax rule); only leads were handled.');
        }
        if ($dry) {
            $this->line('Dry run. Re-run with --confirm after identity is verified.');
        }

        return self::SUCCESS;
    }
}
