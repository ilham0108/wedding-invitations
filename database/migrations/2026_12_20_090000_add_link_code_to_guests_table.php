<?php

use App\Models\Guest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Personal links show the guest's name and a short code ("budi-santoso-k7f3") instead of the 32-character token.
     */
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->string('link_code', 8)->nullable()->after('token');
            $table->json('link_names')->nullable()->after('link_code');
            $table->unique(['invitation_id', 'link_code']);
        });

        Guest::withTrashed()->whereNull('link_code')->select(['id', 'invitation_id'])->chunkById(500, function ($guests): void {
            foreach ($guests as $guest) {
                $guest->timestamps = false;
                $guest->forceFill(['link_code' => Guest::generateLinkCode($guest->invitation_id)])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            // MySQL needs an index on the foreign key; the other invitation_id indexes serve it.
            $table->dropUnique(['invitation_id', 'link_code']);
            $table->dropColumn(['link_code', 'link_names']);
        });
    }
};
