<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClarityTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_clarity_is_absent_when_id_is_unset(): void
    {
        config(['services.clarity.id' => null]);

        $this->get(route('home'))->assertOk()->assertDontSee('clarity.ms', false);
    }

    public function test_clarity_loads_on_public_pages_when_id_is_set_and_masks_the_form(): void
    {
        config(['services.clarity.id' => 'abc123xyz9']);

        $this->get(route('home'))->assertOk()->assertSee('https://www.clarity.ms/tag/', false)->assertSee('abc123xyz9', false);
        $this->get(route('inquiry.create'))->assertOk()->assertSee('data-clarity-mask="True"', false);
    }

    public function test_an_invalid_id_is_ignored(): void
    {
        config(['services.clarity.id' => "x'; alert(1)//"]);

        $this->get(route('home'))->assertOk()->assertDontSee('clarity.ms', false);
    }
}
