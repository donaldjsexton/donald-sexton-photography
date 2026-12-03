<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquireCalendarMobileTest extends TestCase
{
    use RefreshDatabase;

    public function test_title_is_wedding_by_default_and_neutral_for_portrait_visitors(): void
    {
        $this->get(route('inquiry.create'))->assertOk()->assertSee('<title>Check Your Wedding Date', false);
        $this->get(route('inquiry.create', ['type' => 'portrait']))->assertOk()->assertSee('Check Your Date')->assertDontSee('Check Your Wedding Date');
        $this->withHeaders(['Referer' => 'https://donaldsextonphotography.com/clearwater-studio-portraits'])
            ->get(route('inquiry.create'))->assertOk()->assertDontSee('Check Your Wedding Date');
    }
}
