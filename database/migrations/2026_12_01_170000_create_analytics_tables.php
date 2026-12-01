<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_visits', function (Blueprint $table) {
            $table->id();
            $table->string('pv', 36)->unique();          // client-generated page view id
            $table->string('sid', 36)->index();          // anonymous per-tab session id (no cookie)
            $table->string('path', 255)->index();
            $table->string('referrer_host', 120)->nullable();
            $table->string('utm_source', 80)->nullable();
            $table->string('utm_medium', 80)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('device', 12)->nullable();    // mobile|tablet|desktop
            $table->unsignedSmallInteger('viewport_w')->nullable();
            $table->unsignedSmallInteger('viewport_h')->nullable();
            $table->unsignedInteger('seconds_on_page')->default(0);
            $table->unsignedTinyInteger('max_scroll')->default(0); // percent
            $table->boolean('human')->default(false)->index();
            $table->boolean('bot_ua')->default(false);
            $table->string('ip_hash', 64)->nullable();   // salted daily hash, bot filtering only
            $table->timestamp('created_at')->nullable()->index();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('pv', 36)->index();
            $table->string('sid', 36)->index();
            $table->string('type', 24)->index();         // tap|form_start|form_submit|form_abandon|outbound|js_error
            $table->string('path', 255)->nullable();
            $table->string('label', 255)->nullable();    // e.g. call, text, email, contact, field name, host, error text
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
        Schema::dropIfExists('analytics_visits');
    }
};
