<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\DB;

class AnalyticsReport
{
    /** @return array<string, mixed> */
    public function build(int $days = 7): array
    {
        $since = now()->subDays($days);

        $visits = DB::table('analytics_visits')->where('created_at', '>=', $since)->orderBy('created_at')->get();
        $human = $visits->where('human', true)->where('bot_ua', false);
        $events = DB::table('analytics_events')->where('created_at', '>=', $since)->get();
        $humanPvs = $human->pluck('pv')->flip();
        $humanEvents = $events->filter(fn ($e) => $humanPvs->has($e->pv));

        $topPages = $human->groupBy('path')->map(fn ($g, $path) => [
            'path' => $path,
            'human_visits' => $g->count(),
            'avg_seconds' => round($g->avg('seconds_on_page'), 1),
            'avg_scroll_pct' => round($g->avg('max_scroll')),
        ])->sortByDesc('human_visits')->values()->take(20)->all();

        // Exit rate per page: human page views that were the last in their session.
        $exits = [];
        foreach ($human->groupBy('sid') as $sessionVisits) {
            $last = $sessionVisits->sortBy('created_at')->last();
            $exits[$last->path] = ($exits[$last->path] ?? 0) + 1;
        }
        $dropOff = collect($topPages)->map(fn ($p) => [
            'path' => $p['path'],
            'human_visits' => $p['human_visits'],
            'exits' => $exits[$p['path']] ?? 0,
            'exit_rate_pct' => round(100 * ($exits[$p['path']] ?? 0) / max(1, $p['human_visits'])),
        ])->all();

        $submitSids = $humanEvents->where('type', 'form_submit')->pluck('sid')->flip();
        $funnel = $this->funnel($human, $submitSids);

        $tap = fn (string $l) => $humanEvents->where('type', 'tap')->where('label', $l)->count();

        return [
            'days' => $days,
            'since' => $since->toDateTimeString(),
            'visits_total' => $visits->count(),
            'visits_human' => $human->count(),
            'sessions_human' => $human->pluck('sid')->unique()->count(),
            'top_pages' => $topPages,
            'drop_off' => $dropOff,
            'funnel_sessions' => $funnel,
            'taps' => ['call' => $tap('call'), 'text' => $tap('text'), 'email' => $tap('email'), 'contact' => $tap('contact')],
            'forms' => [
                'started' => $humanEvents->where('type', 'form_start')->count(),
                'submitted' => $humanEvents->where('type', 'form_submit')->count(),
                'abandoned' => $humanEvents->where('type', 'form_abandon')->filter(fn ($e) => ! $submitSids->has($e->sid))->count(),
                'abandon_last_field' => $humanEvents->where('type', 'form_abandon')->filter(fn ($e) => ! $submitSids->has($e->sid))
                    ->countBy('label')->sortDesc()->take(10)->all(),
            ],
            'outbound_clicks' => $humanEvents->where('type', 'outbound')->countBy('label')->sortDesc()->take(10)->all(),
            'js_errors' => $events->where('type', 'js_error')->countBy('label')->sortDesc()->take(10)->all(),
            'referrers' => $human->groupBy(fn ($v) => $v->referrer_host ?: '(direct)')->map->count()->sortDesc()->take(10)->all(),
            'devices' => $human->groupBy(fn ($v) => $v->device ?: 'unknown')->map->count()->all(),
            'utm_sources' => $human->whereNotNull('utm_source')->groupBy('utm_source')->map->count()->sortDesc()->all(),
        ];
    }

    /**
     * Human sessions that reached each step: home -> gallery -> inquiry -> submit.
     *
     * @return array<string, int>
     */
    private function funnel($human, $submitSids): array
    {
        $isGallery = fn (string $p) => str_starts_with($p, '/weddings') || str_starts_with($p, '/collections') || str_starts_with($p, '/venues');
        $steps = ['home' => 0, 'gallery' => 0, 'inquiry' => 0, 'submit' => 0];

        foreach ($human->groupBy('sid') as $sid => $sessionVisits) {
            $paths = $sessionVisits->sortBy('created_at')->pluck('path');
            if ($paths->contains('/')) {
                $steps['home']++;
            }
            if ($paths->contains($isGallery)) {
                $steps['gallery']++;
            }
            if ($paths->contains('/inquire')) {
                $steps['inquiry']++;
            }
            if ($submitSids->has($sid) || $paths->contains('/thank-you')) {
                $steps['submit']++;
            }
        }

        return $steps;
    }
}
