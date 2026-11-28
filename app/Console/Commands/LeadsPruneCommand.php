<?php

namespace App\Console\Commands;

use App\Services\Retention\LeadRetention;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('leads:prune
    {--dry-run : Report counts only (the default)}
    {--force : Actually delete. Refused unless LEAD_RETENTION_LIVE=true}
')]
#[Description('Delete unconverted inquiries and quiz entries 24 months after last contact (privacy policy). Dry run by default.')]
class LeadsPruneCommand extends Command
{
    public function handle(LeadRetention $retention): int
    {
        $live = $this->option('force') && ! $this->option('dry-run');

        if ($live && ! config('retention.live')) {
            $this->error('Live deletion is switched off (LEAD_RETENTION_LIVE is not true). Nothing deleted.');
            Log::channel('retention')->warning('prune refused: live deletion disabled');

            return self::FAILURE;
        }

        if (! $live) {
            $counts = $retention->counts();
            $this->line('Cutoff (24 months ago): '.$retention->cutoff()->toDateString());
            $this->table(['Would delete', 'Count'], [
                ['Inquiries (unconverted, no booking/client)', $counts['inquiries']],
                ['Quiz entries', $counts['quiz_leads']],
                ['Prospect contacts left with nothing', $counts['contacts']],
                ['Held back: future event date', $counts['held_future_event']],
            ]);
            Log::channel('retention')->info('lead retention dry run', $counts + ['cutoff' => $retention->cutoff()->toDateString()]);

            return self::SUCCESS;
        }

        $deleted = $retention->prune();
        $this->table(['Deleted', 'Count'], collect($deleted)->map(fn ($n, $k) => [$k, $n])->values()->all());

        return self::SUCCESS;
    }
}
