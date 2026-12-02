<?php

namespace App\Http\Controllers;

use App\Mail\InquiryAcknowledgment;
use App\Mail\InquiryReceived;
use App\Models\Inquiry;
use App\Models\Testimonial;
use App\Services\Availability\AvailabilityCalendar;
use App\Services\Crm\ContactDirectory;
use App\Services\InquiryAvailabilityService;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function create(Request $request, AvailabilityCalendar $availability): View
    {
        $featuredTestimonials = Testimonial::query()
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(1)
            ->get();

        return view('inquiries.create', [
            'prefill' => [
                'primary_name' => trim((string) $request->query('primary_name', '')),
                'email' => trim((string) $request->query('email', '')),
                'event_date' => trim((string) $request->query('event_date', '')),
                'event_type' => trim((string) $request->query('event_type', '')),
                'venue_name' => mb_substr(trim((string) $request->query('venue_name', '')), 0, 255),
                'message' => mb_substr(trim((string) $request->query('message', '')), 0, 500),
            ],
            'featuredTestimonials' => $featuredTestimonials,
            'availabilityCalendar' => $availability->presentation(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (filled($request->input('website')) || $this->submittedTooFast((string) $request->input('form_token'))) {
            return redirect()->route('inquiry.thank-you');
        }

        $validated = $request->validate([
            'primary_name' => ['required', 'string', 'max:255'],
            'partner_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'instagram_handle' => ['nullable', 'string', 'max:255'],
            'event_type' => ['nullable', Rule::in(array_keys(Inquiry::eventTypeOptions()))],
            'event_date' => ['nullable', 'date'],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'location_city' => ['nullable', 'string', 'max:255'],
            'guest_count_range' => ['nullable', 'string', 'max:255'],
            'budget_range' => ['nullable', 'string', 'max:255'],
            'coverage_interest' => ['nullable', 'array'],
            'coverage_interest.*' => ['string', 'max:255'],
            'heard_about' => ['nullable', 'string', 'max:255'],
            'heard_about_other' => ['nullable', 'string', 'max:200'],
            'lead_source' => ['nullable', Rule::in(array_keys(Inquiry::leadSourceOptions()))],
            'message' => ['nullable', 'string'],
            'sms_opt_in_transactional' => ['nullable', 'boolean'],
            'sms_opt_in_marketing' => ['nullable', 'boolean'],
        ]);

        $heardOptions = Inquiry::heardAboutOptions();
        $other = trim((string) ($validated['heard_about_other'] ?? ''));
        unset($validated['heard_about_other']);
        if (($validated['heard_about'] ?? null) === 'Other' && $other !== '') {
            $validated['heard_about'] = 'Other: '.$other;
        }
        if (isset($validated['heard_about'], $heardOptions[explode(':', $validated['heard_about'])[0]])) {
            $validated['lead_source'] ??= $heardOptions[explode(':', $validated['heard_about'])[0]];
        }

        $utm = [
            'utm_source' => $request->string('utm_source')->toString() ?: null,
            'utm_medium' => $request->string('utm_medium')->toString() ?: null,
            'utm_campaign' => $request->string('utm_campaign')->toString() ?: null,
        ];

        // Upsert by email: if this address already has an open inquiry, append
        // the new submission as an inbound message rather than creating a duplicate.
        $existing = Inquiry::query()
            ->where('email', $validated['email'])
            ->whereNotIn('status', ['archived', 'booked'])
            ->latest()
            ->first();

        if ($existing) {
            $existing->messages()->create([
                'direction' => 'inbound',
                'body' => $validated['message'] ?? '(No message — re-submitted via inquiry form.)',
                'sender_name' => $validated['primary_name'],
                'sender_email' => $validated['email'],
                'sent_at' => now(),
            ]);

            $this->notifyStudio($existing);
            $this->pushNotify($existing);

            return redirect()->route('inquiry.thank-you')->with('inquiry_submitted', true);
        }

        $smsConsent = [];
        if (! empty($validated['sms_opt_in_transactional']) || ! empty($validated['sms_opt_in_marketing'])) {
            $smsConsent = [
                'sms_consent_at' => now(),
                'sms_consent_ip' => $request->ip(),
            ];
        }

        $inquiry = Inquiry::create($validated + [
            'status' => 'new',
            'source' => 'site_form',
        ] + $utm + $smsConsent);

        $this->linkContact($inquiry);

        $this->notifyStudio($inquiry);
        $this->acknowledgeClient($inquiry);
        $this->pushNotify($inquiry);

        return redirect()->route('inquiry.thank-you')->with('inquiry_submitted', true);
    }

    /** True when the form token shows the page was submitted less than 3 seconds after render. A missing/invalid token is not blocked. */
    private function submittedTooFast(string $token): bool
    {
        if ($token === '') {
            return false;
        }
        try {
            $issued = (int) \Illuminate\Support\Facades\Crypt::decryptString($token);
        } catch (\Throwable) {
            return false;
        }

        return $issued > 0 && (now()->timestamp - $issued) < 3;
    }

    private function linkContact(Inquiry $inquiry): void
    {
        $directory = app(ContactDirectory::class);
        $contact = $directory->findOrCreate($inquiry->email, 'site_form', [
            'type' => 'couple',
            'name' => $inquiry->primary_name,
            'partner_name' => $inquiry->partner_name,
            'phone' => $inquiry->phone,
            'shoot_type' => $inquiry->event_type,
            'event_date' => $inquiry->event_date,
            'source_detail' => $inquiry->lead_source ?: null,
        ]);

        if (in_array($contact->stage, ['lead'], true)) {
            $contact->update(['stage' => 'inquiry']);
        }

        $inquiry->update(['contact_id' => $contact->id]);
    }

    public function thankYou(): View
    {
        return view('inquiries.thank-you');
    }

    private function notifyStudio(Inquiry $inquiry): void
    {
        $recipient = trim((string) config('mail.inquiry_to'));

        if ($recipient === '') {
            return;
        }

        try {
            Mail::to($recipient)->send(new InquiryReceived($inquiry->loadMissing('venue')));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function acknowledgeClient(Inquiry $inquiry): void
    {
        try {
            $availability = app(InquiryAvailabilityService::class)->forDate($inquiry->event_date);

            Mail::to($inquiry->email, $inquiry->primary_name)
                ->send(new InquiryAcknowledgment($inquiry, $availability));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function pushNotify(Inquiry $inquiry): void
    {
        try {
            app(WebPushService::class)->notify(
                'New inquiry from '.$inquiry->primary_name,
                $inquiry->event_date
                    ? $inquiry->event_date->format('F j, Y').' · '.$inquiry->email
                    : $inquiry->email,
                route('admin.inquiries.edit', $inquiry),
            );
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
