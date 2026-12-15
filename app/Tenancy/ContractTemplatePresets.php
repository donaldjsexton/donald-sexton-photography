<?php

namespace App\Tenancy;

/**
 * Starter contract templates keyed by vendor type. Photographers get a full
 * wedding photography agreement; every other vendor type gets a generalized
 * services agreement with the same structure. Used when provisioning a new
 * tenant and when backfilling existing sites.
 */
class ContractTemplatePresets
{
    /**
     * The default contract template for a vendor type. Unknown types fall back
     * to the platform default vendor type.
     *
     * @return array{name: string, title: string, description: string, body: string}
     */
    public static function forVendorType(?string $vendorType): array
    {
        $vendorType = VendorPresets::normalize($vendorType);

        if ($vendorType === 'photographer') {
            return [
                'name' => 'Wedding Photography Agreement',
                'title' => 'Wedding Photography Agreement',
                'description' => 'Default wedding photography agreement — online gallery delivery, signed online.',
                'body' => self::photographerBody(),
            ];
        }

        $label = VendorPresets::name($vendorType);

        return [
            'name' => $label.' Services Agreement',
            'title' => $label.' Services Agreement',
            'description' => 'Default '.$label.' services agreement, signed online.',
            'body' => str_replace('[[PROVIDER]]', $label, self::genericBody()),
        ];
    }

    /**
     * Plain-language agreement for studio/family portrait sessions. Kept
     * separate from the wedding presets; added as a non-default template.
     *
     * @return array{name: string, title: string, description: string, body: string}
     */
    public static function portraitSession(): array
    {
        return [
            'name' => 'Portrait Session Agreement',
            'title' => 'Portrait Session Agreement',
            'description' => 'Family, couples and individual portrait sessions with online gallery delivery.',
            'body' => self::portraitBody(),
        ];
    }

    private static function portraitBody(): string
    {
        return <<<'BODY'
            This Portrait Session Agreement ("Agreement") is made between {{photographer_name}} ("Photographer") and {{client_name}} ("Client") for the portrait session described below.

            SESSION DETAILS
            Session: {{event_name}}
            Date and time: {{event_date}}
            Location: {{event_location}}

            WHAT'S INCLUDED
            - A portrait session of up to about one hour
            - 20 professionally edited, full-resolution digital images, chosen by the Photographer
            - A private online gallery to view, download, and share the images

            Images are delivered digitally through the online gallery. Prints, albums, and extra edited images are not included unless agreed in writing.

            FEES AND PAYMENT
            The session fee is set out in the accompanying invoice. The balance is due on or before the session date, and the session is held for the Client once this Agreement is signed and the amount due at signing is paid.

            RESCHEDULING AND CANCELLATION
            Life happens. The Client may reschedule once at no charge with at least 48 hours' notice, subject to the Photographer's availability. Changes with less than 48 hours' notice, or a missed session, may be charged a rescheduling fee or forfeit the session fee. If the Photographer must cancel, the Client may choose a new date or receive a full refund of amounts paid. Weather that makes an outdoor session unsafe or unworkable will be rescheduled at no charge.

            ARRIVING AND SAFETY
            Please arrive on time, because late starts shorten the session. The Client is responsible for the safety and supervision of children and guests, and for any props or equipment they bring, and agrees that all participants take part at their own risk. The Photographer may stop the session if conditions are unsafe.

            DELIVERY
            The online gallery is usually ready about four weeks after the session. The gallery link will be emailed to the Client, and the Client should download and back up their images, since gallery access is not permanent.

            COPYRIGHT AND PRINT RELEASE
            The Photographer keeps the copyright to the images. The Client receives a personal-use license to print, share, and post the delivered images, with credit to the Photographer where reasonable, and may not sell them or use them commercially without written permission. Edited images may not be re-edited, filtered, or altered in a way that changes their look.

            USE OF IMAGES
            The Client allows the Photographer to use images from the session for portfolio, website, and social media purposes. The Client may opt out by telling the Photographer in writing, before or after the session, and the Photographer will not use the images from then on.

            LIMITATION
            The Photographer will make every effort to deliver the images described above. If images are lost or damaged for reasons outside the Photographer's control, liability is limited to a refund of the fees paid.

            ENTIRE AGREEMENT
            This Agreement is the full understanding between the parties and can only be changed in writing by both.

            ACKNOWLEDGMENT
            By signing, the Client confirms they have read, understood, and agree to the terms of this Agreement.

            Contract {{contract_number}} · Issued {{issue_date}}
            BODY;
    }

    private static function photographerBody(): string
    {
        return <<<'BODY'
            This Wedding Photography Agreement ("Agreement") is made between {{photographer_name}} ("Photographer") and {{client_name}} ("Client") for the wedding photography services described below. It becomes binding when signed.

            EVENT DETAILS
            Event: {{event_name}}
            Date: {{event_date}}
            Location: {{event_location}}

            Coverage start and end times, getting-ready and reception locations, and any additional dates or times will be confirmed in writing with the Photographer before the event.

            WHAT'S INCLUDED
            - Preparation and getting-ready coverage
            - Ceremony coverage
            - Family and group portraits
            - Couple's portraits
            - Reception coverage
            - A private online gallery of edited, full-resolution images to view, download, and share with family and friends

            All images are delivered digitally through the online gallery. No physical media or prints (DVD, CD, USB, or printed photographs) are included unless agreed in writing.

            FEES AND PAYMENT
            The total photography fee is set out in the accompanying invoice. A non-refundable booking fee of 50% of the total fee is due when this Agreement is signed and reserves the Photographer for the event date. The remaining balance is due on or before the event date. The date is not held until the signed Agreement and booking fee are received. Any additional services agreed in writing will be added to the balance.

            EXPENSES
            Unless provided by the Client, the Client is responsible for reasonable travel, accommodation, meal, and transport costs related to the event. Any such costs will be agreed in advance.

            RESERVATION
            A signed Agreement and the booking fee are required to reserve the coverage described above.

            ENTIRE AGREEMENT
            This Agreement is the entire understanding between the Photographer and the Client and supersedes any prior or simultaneous agreements. It may be changed only in writing, signed by both parties. Waiving one provision does not waive any other.

            PRE-EVENT CONSULTATION
            The parties will hold a consultation two to three weeks before the event to confirm the schedule, locations, and the Client's written list of requested photographs. The Client agrees to set aside at least one hour, ending about thirty minutes before the ceremony, and a further thirty-minute window afterward, for photographs that cannot be taken during the event itself. If late arrivals shorten this time, the Photographer is not responsible for photographs that could not be taken as a result.

            COOPERATION
            Great results depend on friendly cooperation and clear communication. The Photographer recommends the Client appoint a guide to point out important people for candid and group photographs. The Photographer is not responsible for missed people or moments when no one is available to identify or gather them, when key individuals do not appear or cooperate, or when relevant details were not shared in advance.

            SCHEDULE AND PUNCTUALITY
            The shooting schedule and approach are designed to accomplish the Client's wishes in a relaxed and enjoyable way. Punctuality and cooperation from everyone involved are essential. Coverage begins at the agreed start time.

            VENUE RULES
            The Photographer must work within the guidelines of the ceremony officiant and venue management, and the Client accepts the technical results of any restrictions those guidelines impose. Negotiating any change to those guidelines is the Client's responsibility; the Photographer will offer technical recommendations only.

            COPYRIGHT AND USAGE
            Until the total fee is paid in full, all photographs remain the property of the Photographer and are protected by copyright; they may not be reproduced in any way without the Photographer's written permission. On final payment, the Client receives a personal-use license to the edited images: the Client may print, copy, and share them with family and friends for personal, non-commercial purposes. The Client must obtain the Photographer's written permission before the Client, family, or friends publish or sell any image for profit.

            PORTFOLIO AND PROMOTION
            The Client grants the Photographer permission to use selected images from the event for portfolio, website, social media, advertising, competitions, and other promotional purposes, and releases any claim to profits that may arise from such use.

            LIMIT OF LIABILITY
            If the Photographer is injured or becomes too ill to photograph the event, the Photographer will make every effort to arrange a suitable replacement. If no suitable replacement is found, the Photographer's liability is limited to a refund of all payments received for the event. The Photographer takes the utmost care in capturing, storing, and processing images. However, if images are lost, stolen, or destroyed for any reason within or beyond the Photographer's control, the Photographer's liability is limited to a refund of all payments received for the event. For a partial loss, liability is limited to a prorated portion of the fee based on the percentage of images affected.

            CANCELLATION
            The booking fee is non-refundable. If the Client cancels, the booking fee is retained as liquidated damages, and the Client remains responsible for any costs the Photographer has reasonably incurred up to the date of cancellation.

            DELIVERY
            Edited images are delivered through the private online gallery. Post-production generally takes around a month, though the timeline varies with the size of the gallery and the time of year; the Photographer will confirm an estimated delivery date during the pre-event consultation. The gallery remains available for download for the period communicated by the Photographer.

            ACKNOWLEDGMENT
            By signing, the Client confirms they have read, understood, and agree to the terms of this Agreement.

            Contract {{contract_number}} · Issued {{issue_date}}
            BODY;
    }

    private static function genericBody(): string
    {
        return <<<'BODY'
            This [[PROVIDER]] Services Agreement ("Agreement") is made between {{business_name}} (the "[[PROVIDER]]") and {{client_name}} ("Client") for the services described below. It becomes binding when signed.

            EVENT DETAILS
            Event: {{event_name}}
            Date: {{event_date}}
            Location: {{event_location}}

            The services, schedule, locations, and any additional dates or times will be confirmed in writing with the [[PROVIDER]] before the event.

            SERVICES
            The [[PROVIDER]] will provide the services agreed between the parties for the event. The specific scope, timings, and any add-ons will be confirmed in writing during the pre-event consultation.

            FEES AND PAYMENT
            The total fee is set out in the accompanying invoice. A non-refundable booking fee of 50% of the total fee is due when this Agreement is signed and reserves the [[PROVIDER]] for the event date. The remaining balance is due on or before the event date. The date is not held until the signed Agreement and booking fee are received. Any additional services agreed in writing will be added to the balance.

            EXPENSES
            Unless provided by the Client, the Client is responsible for reasonable travel, accommodation, meal, and transport costs related to the event. Any such costs will be agreed in advance.

            RESERVATION
            A signed Agreement and the booking fee are required to reserve the services described above.

            ENTIRE AGREEMENT
            This Agreement is the entire understanding between the [[PROVIDER]] and the Client and supersedes any prior or simultaneous agreements. It may be changed only in writing, signed by both parties. Waiving one provision does not waive any other.

            PRE-EVENT CONSULTATION
            The parties will hold a consultation two to three weeks before the event to confirm the schedule, locations, and the Client's requests in writing.

            COOPERATION
            Great results depend on friendly cooperation and clear communication. The [[PROVIDER]] is not responsible for outcomes affected by people who do not appear or cooperate, or by relevant details that were not shared in advance.

            SCHEDULE AND PUNCTUALITY
            The schedule and approach are designed to accomplish the Client's wishes in a relaxed and enjoyable way. Punctuality and cooperation from everyone involved are essential. Service begins at the agreed start time.

            VENUE RULES
            The [[PROVIDER]] must work within the guidelines of the venue and event officials, and the Client accepts the results of any restrictions those guidelines impose. Negotiating any change to those guidelines is the Client's responsibility; the [[PROVIDER]] will offer recommendations only.

            PORTFOLIO AND PROMOTION
            The Client grants the [[PROVIDER]] permission to reference the event — including photos, recordings, or testimonials where applicable — for portfolio, website, social media, advertising, and other promotional purposes, and releases any claim to profits that may arise from such use.

            LIMIT OF LIABILITY
            If the [[PROVIDER]] is injured or becomes too ill to perform, the [[PROVIDER]] will make every effort to arrange a suitable replacement. If no suitable replacement is found, the [[PROVIDER]]'s liability is limited to a refund of all payments received for the event. For any other failure to perform within or beyond the [[PROVIDER]]'s control, liability is limited to a refund of payments received for the event.

            CANCELLATION
            The booking fee is non-refundable. If the Client cancels, the booking fee is retained as liquidated damages, and the Client remains responsible for any costs the [[PROVIDER]] has reasonably incurred up to the date of cancellation.

            DELIVERY
            Any agreed deliverables will be provided within the timeframe confirmed during the pre-event consultation.

            ACKNOWLEDGMENT
            By signing, the Client confirms they have read, understood, and agree to the terms of this Agreement.

            Contract {{contract_number}} · Issued {{issue_date}}
            BODY;
    }
}
