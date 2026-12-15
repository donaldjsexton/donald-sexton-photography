<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Services\Payments\SquareTokenRefresher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('square:refresh-token {--force : Refresh even when the token is not close to expiring}')]
#[Description('Refresh the connected Square OAuth token so online payments keep working between charges.')]
class SquareRefreshTokenCommand extends Command
{
    public function handle(SquareTokenRefresher $refresher): int
    {
        $settings = SiteSetting::current();

        if (! $settings->squareIsConnected()) {
            $this->info('Square is not connected; nothing to refresh.');

            return self::SUCCESS;
        }

        $ok = $this->option('force')
            ? $refresher->refresh($settings)
            : $refresher->refreshIfExpiring($settings);

        $settings->refresh();
        $expires = $settings->square_token_expires_at?->toDateTimeString() ?? 'unknown';

        if ($ok) {
            $this->info("Square token refreshed; expires {$expires}.");

            return self::SUCCESS;
        }

        $expired = $settings->square_token_expires_at !== null && $settings->square_token_expires_at->isPast();
        $this->{$expired ? 'error' : 'info'}($expired
            ? "Square token is expired ({$expires}) and could not be refreshed."
            : "Square token not due for refresh (expires {$expires}).");

        return $expired ? self::FAILURE : self::SUCCESS;
    }
}
