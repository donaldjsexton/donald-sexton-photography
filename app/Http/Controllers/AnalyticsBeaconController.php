<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * First-party analytics beacon. Stores no cookies, no IP and no form values.
 * The IP is only kept as a daily-salted hash so repeat bot traffic can be spotted.
 */
class AnalyticsBeaconController extends Controller
{
    private const TYPES = ['tap', 'form_start', 'form_step', 'form_submit', 'form_abandon', 'outbound', 'js_error'];

    public function __invoke(Request $request): Response
    {
        if (! config('services.analytics.enabled')) {
            return response()->noContent();
        }

        $data = json_decode((string) $request->getContent(), true);
        if (! is_array($data)) {
            return response()->noContent();
        }

        $pv = $this->id($data['pv'] ?? null);
        $sid = $this->id($data['sid'] ?? null);
        if (! $pv || ! $sid) {
            return response()->noContent();
        }

        $path = $this->path($data['path'] ?? '/');
        $now = now();

        if (($data['t'] ?? '') === 'pv') {
            $ua = (string) $request->userAgent();
            DB::table('analytics_visits')->insertOrIgnore([
                'pv' => $pv,
                'sid' => $sid,
                'path' => $path,
                'referrer_host' => $this->str($data['ref'] ?? null, 120),
                'utm_source' => $this->str($data['us'] ?? null, 80),
                'utm_medium' => $this->str($data['um'] ?? null, 80),
                'utm_campaign' => $this->str($data['uc'] ?? null, 120),
                'device' => in_array($data['dev'] ?? null, ['mobile', 'tablet', 'desktop'], true) ? $data['dev'] : null,
                'viewport_w' => $this->int($data['vw'] ?? null, 20000),
                'viewport_h' => $this->int($data['vh'] ?? null, 20000),
                'bot_ua' => $ua === '' || (bool) preg_match('/bot|crawl|spider|slurp|headless|lighthouse|curl|wget|python|httpclient|preview|monitor/i', $ua),
                'ip_hash' => hash('sha256', $request->ip().'|'.$now->toDateString().'|'.config('app.key')),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return response()->noContent();
        }

        // End-of-page report: time, scroll, human flag and batched events.
        $update = ['updated_at' => $now];
        if (isset($data['sec'])) {
            $update['seconds_on_page'] = $this->int($data['sec'], 86400) ?? 0;
        }
        if (isset($data['scr'])) {
            $update['max_scroll'] = $this->int($data['scr'], 100) ?? 0;
        }
        if (! empty($data['human'])) {
            $update['human'] = true;
        }
        DB::table('analytics_visits')->where('pv', $pv)->update($update);

        $rows = [];
        foreach (array_slice((array) ($data['ev'] ?? []), 0, 25) as $event) {
            if (! is_array($event) || ! in_array($event['type'] ?? null, self::TYPES, true)) {
                continue;
            }
            $rows[] = [
                'pv' => $pv,
                'sid' => $sid,
                'type' => $event['type'],
                'path' => $path,
                'label' => $this->str($event['label'] ?? null, 255),
                'created_at' => $now,
            ];
        }
        if ($rows) {
            DB::table('analytics_events')->insert($rows);
        }

        return response()->noContent();
    }

    private function id(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^[A-Za-z0-9-]{8,36}$/', $v) ? $v : null;
    }

    private function path(mixed $v): string
    {
        $p = parse_url((string) $v, PHP_URL_PATH);

        return mb_substr(is_string($p) && $p !== '' ? $p : '/', 0, 255);
    }

    private function str(mixed $v, int $max): ?string
    {
        $v = is_string($v) ? trim($v) : '';

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private function int(mixed $v, int $max): ?int
    {
        return is_numeric($v) ? max(0, min($max, (int) $v)) : null;
    }
}
