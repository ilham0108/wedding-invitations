<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_settings', function (Blueprint $table) {
            // Message for sending one by one from the client's own WhatsApp; null is the standard text.
            $table->text('manual_message')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invitation_settings', function (Blueprint $table) {
            $table->dropColumn('manual_message');
        });
    }
};
