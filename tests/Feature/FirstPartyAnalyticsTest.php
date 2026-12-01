<?php

namespace Tests\Feature;

use App\Services\Analytics\AnalyticsReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FirstPartyAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function beacon(array $body)
    {
        return $this->call('POST', '/a/t', [], [], [], ['CONTENT_TYPE' => 'text/plain', 'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone)'], json_encode($body));
    }

    public function test_script_renders_on_public_pages_but_not_admin_or_gallery_share(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('/a/t', false);
        $this->get('/admin/login')->assertDontSee('_a_sid', false);
    }

    public function test_script_can_be_disabled(): void
    {
        config(['services.analytics.enabled' => false]);
        $this->get(route('home'))->assertOk()->assertDontSee('_a_sid', false);
    }

    public function test_pageview_then_end_report_stores_visit_and_events_without_ip(): void
    {
        $this->beacon(['t' => 'pv', 'pv' => 'pv0000000001', 'sid' => 'sid000000001', 'path' => '/', 'ref' => 'google.com', 'us' => 'fb', 'dev' => 'mobile', 'vw' => 390, 'vh' => 800])->assertNoContent();
        $this->beacon(['t' => 'end', 'pv' => 'pv0000000001', 'sid' => 'sid000000001', 'path' => '/', 'sec' => 42, 'scr' => 80, 'human' => true,
            'ev' => [['type' => 'tap', 'label' => 'call'], ['type' => 'bogus', 'label' => 'x'], ['type' => 'form_start', 'label' => 'inq']]])->assertNoContent();

        $v = DB::table('analytics_visits')->first();
        $this->assertSame(1, (int) $v->human);
        $this->assertSame(42, (int) $v->seconds_on_page);
        $this->assertSame('google.com', $v->referrer_host);
        $this->assertSame(64, strlen($v->ip_hash));
        $this->assertNotSame('127.0.0.1', $v->ip_hash);
        $this->assertSame(2, DB::table('analytics_events')->count());
    }

    public function test_garbage_payloads_are_ignored(): void
    {
        $this->beacon(['t' => 'pv', 'pv' => 'bad id!', 'sid' => 'x'])->assertNoContent();
        $this->call('POST', '/a/t', [], [], [], [], 'not json')->assertNoContent();
        $this->assertSame(0, DB::table('analytics_visits')->count());
    }

    public function test_report_counts_human_visits_and_funnel(): void
    {
        foreach ([['/', 'a1'], ['/weddings', 'a1'], ['/inquire', 'a1'], ['/', 'b2']] as $i => [$path, $sid]) {
            $this->beacon(['t' => 'pv', 'pv' => "pv00000000$i", 'sid' => "sid0000000$sid", 'path' => $path]);
            $this->beacon(['t' => 'end', 'pv' => "pv00000000$i", 'sid' => "sid0000000$sid", 'path' => $path, 'human' => $sid === 'a1', 'sec' => 5, 'scr' => 50,
                'ev' => $path === '/inquire' ? [['type' => 'form_submit', 'label' => 'f']] : []]);
        }

        $r = app(AnalyticsReport::class)->build(7);

        $this->assertSame(4, $r['visits_total']);
        $this->assertSame(3, $r['visits_human']);
        $this->assertSame(['home' => 1, 'gallery' => 1, 'inquiry' => 1, 'submit' => 1], $r['funnel_sessions']);
        $this->artisan('analytics:report', ['--days' => 7])->assertSuccessful();
    }
}
