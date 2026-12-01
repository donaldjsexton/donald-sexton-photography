<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('analytics:prune {--days=400 : Keep this many days}')]
#[Description('Delete first-party analytics rows older than the retention window.')]
class AnalyticsPruneCommand extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subDays(max(30, (int) $this->option('days')));
        $v = DB::table('analytics_visits')->where('created_at', '<', $cutoff)->delete();
        $e = DB::table('analytics_events')->where('created_at', '<', $cutoff)->delete();
        $this->info("Deleted {$v} visits, {$e} events older than {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}
