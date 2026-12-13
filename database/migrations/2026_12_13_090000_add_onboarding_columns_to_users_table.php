<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the user closed the dashboard welcome guide and the editor tour; null = not seen yet, so it opens by itself.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('onboarding_seen_at')->nullable()->after('suspended_at');
            $table->timestamp('editor_tour_seen_at')->nullable()->after('onboarding_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['onboarding_seen_at', 'editor_tour_seen_at']);
        });
    }
};
