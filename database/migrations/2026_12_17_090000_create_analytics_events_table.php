<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public invitation events (rules.md sections 53-54). No IP, no user agent, no guest: "visitor" is a daily
     * rotating hash that only tells one visitor of that day from another.
     */
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('event', 30);
            $table->char('visitor', 16)->nullable();
            $table->string('device', 10)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['invitation_id', 'event', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
