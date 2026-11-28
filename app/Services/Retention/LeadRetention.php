<?php

namespace App\Services\Retention;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Implements the privacy-policy promise: unconverted inquiries and quiz
 * entries are deleted 24 months after the last contact. Anything that became
 * a client, booking, contract or invoice is never touched (those records are
 * kept 7 years under their own rule). Suppressions (do-not-contact emails)
 * are kept so a person who opted out is not mailed again.
 *
 * Uses the query builder with no site scope so one run covers every site.
 */
class LeadRetention
{
    public const MONTHS = 24;

    public function cutoff(): Carbon
    {
        return now()->subMonths(self::MONTHS);
    }

    /** Inquiries safe to delete: unconverted, quiet for 24 months, no future event. */
    public function inquiryQuery(): Builder
    {
        $cutoff = $this->cutoff();
        $lastMessage = DB::table('inquiry_messages')
            ->selectRaw('max(created_at)')
            ->whereColumn('inquiry_messages.inquiry_id', 'inquiries.id');

        return DB::table('inquiries')
            ->where('status', '!=', 'booked')
            ->whereNull('client_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('booked_jobs')->whereColumn('booked_jobs.inquiry_id', 'inquiries.id'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('wedding_questionnaires')->whereColumn('wedding_questionnaires.inquiry_id', 'inquiries.id')->whereNotNull('wedding_questionnaires.client_id'))
            ->where(fn ($q) => $q->whereNull('event_date')->orWhere('event_date', '<', now()->toDateString()))
            ->where('updated_at', '<', $cutoff)
            ->where('created_at', '<', $cutoff)
            ->where(fn ($q) => $q->whereNull('first_responded_at')->orWhere('first_responded_at', '<', $cutoff))
            ->where(fn ($q) => $q->whereRaw('('.$lastMessage->toSql().') is null')->orWhereRaw('('.$lastMessage->toSql().') < ?', [$cutoff]));
    }

    /** Quiz entries older than 24 months whose email never became a client, booking or recent lead. */
    public function quizLeadQuery(): Builder
    {
        $cutoff = $this->cutoff();

        return DB::table('quiz_leads')
            ->where('created_at', '<', $cutoff)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('clients')->whereColumn('clients.email', 'quiz_leads.email'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('inquiries')->whereColumn('inquiries.email', 'quiz_leads.email')
                ->where(fn ($w) => $w->where('status', 'booked')->orWhereNotNull('client_id')->orWhere('updated_at', '>=', $cutoff)));
    }

    /** @return array{inquiries:int, quiz_leads:int, contacts:int, held_future_event:int} */
    public function counts(): array
    {
        return [
            'inquiries' => $this->inquiryQuery()->count(),
            'quiz_leads' => $this->quizLeadQuery()->count(),
            'contacts' => count($this->orphanContactIds($this->inquiryQuery()->pluck('contact_id'), $this->quizLeadQuery()->pluck('contact_id'))),
            'held_future_event' => DB::table('inquiries')->where('status', '!=', 'booked')->whereNull('client_id')
                ->where('event_date', '>=', now()->toDateString())->where('updated_at', '<', $this->cutoff())->count(),
        ];
    }

    /**
     * Contacts that only existed because of a deleted lead: prospect type, no
     * client, and no inquiry or quiz entry left that points at them.
     *
     * @param  iterable<int|null>  $inquiryContactIds
     * @param  iterable<int|null>  $quizContactIds
     * @return list<int>
     */
    public function orphanContactIds(iterable $inquiryContactIds, iterable $quizContactIds): array
    {
        $ids = collect($inquiryContactIds)->merge($quizContactIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $gone = [
            'inquiries' => $this->inquiryQuery()->pluck('id')->all(),
            'quiz_leads' => $this->quizLeadQuery()->pluck('id')->all(),
        ];

        return DB::table('contacts')->whereIn('id', $ids)->whereNull('client_id')->where('type', 'prospect')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('clients')->whereColumn('clients.contact_id', 'contacts.id'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('inquiries')->whereColumn('inquiries.contact_id', 'contacts.id')->whereNotIn('inquiries.id', $gone['inquiries']))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('quiz_leads')->whereColumn('quiz_leads.contact_id', 'contacts.id')->whereNotIn('quiz_leads.id', $gone['quiz_leads']))
            ->pluck('id')->map(fn ($i) => (int) $i)->all();
    }

    /** Delete for real. Returns the counts actually deleted. */
    public function prune(): array
    {
        $inq = $this->inquiryQuery()->get(['id', 'contact_id']);
        $quiz = $this->quizLeadQuery()->get(['id', 'contact_id']);
        $orphans = $this->orphanContactIds($inq->pluck('contact_id'), $quiz->pluck('contact_id'));

        return DB::transaction(function () use ($inq, $quiz, $orphans) {
            // Messages and questionnaires cascade from the inquiry row.
            $deleted = [
                'inquiries' => DB::table('inquiries')->whereIn('id', $inq->pluck('id'))->delete(),
                'quiz_leads' => DB::table('quiz_leads')->whereIn('id', $quiz->pluck('id'))->delete(),
            ];
            DB::table('suppressions')->whereIn('contact_id', $orphans)->update(['contact_id' => null]);
            $deleted['contacts'] = DB::table('contacts')->whereIn('id', $orphans)->delete();
            Log::channel('retention')->info('lead retention prune', $deleted + ['cutoff' => $this->cutoff()->toDateString()]);

            return $deleted;
        });
    }

    /**
     * Honour a data-deletion request for one email: remove leads, quiz entries
     * and the contact. Clients with invoices or contracts are kept (the 7-year
     * financial rule) and reported. A suppression row is added so they are not
     * mailed again.
     *
     * @return array{inquiries:int, quiz_leads:int, contacts:int, retained_client:bool}
     */
    public function erase(string $email, bool $dry): array
    {
        $email = mb_strtolower(trim($email));
        $client = DB::table('clients')->whereRaw('lower(email) = ?', [$email])->exists();
        $inqIds = DB::table('inquiries')->whereRaw('lower(email) = ?', [$email])
            ->where('status', '!=', 'booked')->whereNull('client_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('booked_jobs')->whereColumn('booked_jobs.inquiry_id', 'inquiries.id'))
            ->pluck('id');
        $quizIds = DB::table('quiz_leads')->whereRaw('lower(email) = ?', [$email])->pluck('id');
        $contactIds = $client ? collect() : DB::table('contacts')->where('email', $email)->pluck('id');
        $result = ['inquiries' => $inqIds->count(), 'quiz_leads' => $quizIds->count(), 'contacts' => $contactIds->count(), 'retained_client' => $client];
        if ($dry) {
            return $result;
        }

        DB::transaction(function () use ($email, $inqIds, $quizIds, $contactIds, $result) {
            DB::table('inquiries')->whereIn('id', $inqIds)->delete();
            DB::table('quiz_leads')->whereIn('id', $quizIds)->delete();
            DB::table('suppressions')->whereIn('contact_id', $contactIds)->update(['contact_id' => null]);
            DB::table('contacts')->whereIn('id', $contactIds)->delete();
            // Keep just the email on the do-not-contact list so they are never mailed again.
            if (! DB::table('suppressions')->where('email', $email)->exists()) {
                $site = DB::table('suppressions')->value('site_id') ?? DB::table('sites')->value('id') ?? 1;
                DB::table('suppressions')->insert(['site_id' => $site, 'email' => $email, 'source' => 'manual', 'reason' => 'Data deletion request', 'suppressed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            }
            Log::channel('retention')->info('data deletion request honoured', ['email_sha1' => sha1($email)] + $result);
        });

        return $result;
    }
}
