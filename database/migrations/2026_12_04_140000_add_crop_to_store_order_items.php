<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_order_items', function (Blueprint $table) {
            // Client-chosen crop {x, y, zoom} (x/y = crop centre as 0..1 of the photo), for WHCC later.
            $table->json('crop')->nullable()->after('resolution_warning');
            $table->string('frame_color', 20)->nullable()->after('crop');
        });
    }

    public function down(): void
    {
        Schema::table('store_order_items', function (Blueprint $table) {
            $table->dropColumn(['crop', 'frame_color']);
        });
    }
};
