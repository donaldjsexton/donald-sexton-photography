@props([
    'content',
])

@php
    $faqStart = $content->collections()->min('starting_price');
    $faqStartLabel = $faqStart ? '$'.number_format((float) $faqStart, 0) : '$2,100';
    $homeFaqs = [
        [
            'question' => 'How much does wedding photography cost?',
            'answer' => 'Wedding collections start at '.$faqStartLabel.'. Pricing for every collection is listed on the collections page, and portrait sessions start at $450.',
        ],
        [
            'question' => 'Where do you photograph?',
            'answer' => 'I am based in Clearwater, Florida, at 1153 Lakeview Rd, 33756. I photograph in Clearwater, on Clearwater Beach, in St. Petersburg, in Tampa and around Tampa Bay, and I travel for weddings and elopements across Florida.',
        ],
        [
            'question' => 'How do I check my date?',
            'answer' => 'Send your date and venue through the inquiry form. I reply personally, usually within 24 hours, with availability and next steps.',
        ],
    ];
@endphp

<script type="application/ld+json">{!! json_encode(\App\Support\StructuredData::faqPage($homeFaqs), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

<section class="section" aria-labelledby="home-faqs-heading" data-reveal>
    <div class="page-shell--tight page-stack">
        <x-editorial.section-heading eyebrow="FAQ" title="Common questions." />

        <dl class="venue-faqs">
            @foreach ($homeFaqs as $faq)
                <div class="venue-faqs__item">
                    <dt class="venue-faqs__question">{{ $faq['question'] }}</dt>
                    <dd class="venue-faqs__answer">{{ $faq['answer'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
