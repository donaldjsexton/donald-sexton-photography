<?php

namespace App\Console\Commands;

use App\Services\Analytics\AnalyticsReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('analytics:report {--days=7 : Look-back window in days}')]
#[Description('Print first-party analytics as JSON: visits, human visits, top pages, drop-off, funnel, taps, forms, errors.')]
class AnalyticsReportCommand extends Command
{
    public function handle(AnalyticsReport $report): int
    {
        $this->line(json_encode($report->build(max(1, (int) $this->option('days'))), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
