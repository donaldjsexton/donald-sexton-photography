<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Inquiry;
use App\Models\QuizLead;
use App\Services\Retention\LeadRetention;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LeadRetentionTest extends TestCase
{
    use RefreshDatabase;

    private function old(string $status = 'new', array $extra = []): Inquiry
    {
        $i = Inquiry::factory()->create(array_merge(['status' => $status, 'event_date' => now()->subYears(2)->toDateString()], $extra));
        DB::table('inquiries')->where('id', $i->id)->update(['created_at' => now()->subMonths(30), 'updated_at' => now()->subMonths(30)]);

        return $i;
    }

    private function oldQuiz(string $email): QuizLead
    {
        $q = QuizLead::create([
            'first_name' => 'Sam', 'email' => $email, 'result' => 'essential', 'score' => 3, 'answers' => [],
            'consent_at' => now()->subMonths(30), 'unsubscribe_token' => bin2hex(random_bytes(20)),
        ]);
        DB::table('quiz_leads')->where('id', $q->id)->update(['created_at' => now()->subMonths(30)]);

        return $q;
    }

    public function test_dry_run_counts_and_deletes_nothing(): void
    {
        $this->old();
        $this->oldQuiz('a@example.test');

        $this->artisan('leads:prune --dry-run')->assertSuccessful();

        $this->assertSame(1, Inquiry::count());
        $this->assertSame(1, QuizLead::count());
        $this->assertSame(['inquiries' => 1, 'quiz_leads' => 1, 'contacts' => 0, 'held_future_event' => 0], app(LeadRetention::class)->counts());
    }

    public function test_force_is_refused_while_live_deletion_is_off(): void
    {
        $this->old();

        $this->artisan('leads:prune --force')->assertFailed();

        $this->assertSame(1, Inquiry::count());
    }

    public function test_live_run_deletes_only_unconverted_old_leads(): void
    {
        config(['retention.live' => true]);
        $stale = $this->old();
        $booked = $this->old('booked');
        $recent = Inquiry::factory()->create();
        $future = $this->old('new', ['event_date' => now()->addYear()->toDateString()]);
        $client = Client::factory()->create();
        $converted = $this->old('new', ['client_id' => $client->id]);

        $this->artisan('leads:prune --force')->assertSuccessful();

        $this->assertNull(Inquiry::find($stale->id));
        foreach ([$booked, $recent, $future, $converted] as $kept) {
            $this->assertNotNull(Inquiry::find($kept->id), 'kept inquiry '.$kept->id);
        }
        $this->assertNotNull(Client::find($client->id));
    }

    public function test_quiz_entry_for_a_client_email_is_kept(): void
    {
        $client = Client::factory()->create();
        $this->oldQuiz($client->email);
        $this->oldQuiz('gone@example.test');

        $counts = app(LeadRetention::class)->counts();

        $this->assertSame(1, $counts['quiz_leads']);
    }

    public function test_erase_removes_leads_and_adds_suppression(): void
    {
        $inq = Inquiry::factory()->create(['email' => 'Erase.Me@Example.test']);
        $this->oldQuiz('erase.me@example.test');

        $this->artisan('leads:erase erase.me@example.test')->assertSuccessful();
        $this->assertNotNull(Inquiry::find($inq->id), 'dry run must not delete');

        $this->artisan('leads:erase erase.me@example.test --confirm')->assertSuccessful();

        $this->assertNull(Inquiry::find($inq->id));
        $this->assertSame(0, QuizLead::count());
        $this->assertSame(1, DB::table('suppressions')->where('email', 'erase.me@example.test')->count());
    }

    public function test_erase_keeps_client_records(): void
    {
        $client = Client::factory()->create(['email' => 'client@example.test']);

        $this->artisan('leads:erase client@example.test --confirm')->assertSuccessful();

        $this->assertNotNull(Client::find($client->id));
    }
}
