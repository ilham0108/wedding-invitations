<?php

use App\Enums\RoleSlug;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('code', 40)->unique();
            // Internal note for staff, never shown to customers.
            $table->string('description')->nullable();
            $table->string('type', 20);
            // Percent (1-100) or whole rupiah, depending on type.
            $table->unsignedBigInteger('value');
            // Cap for percent vouchers, in rupiah.
            $table->unsignedBigInteger('max_discount')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->boolean('once_per_user')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // No rows = the voucher works for every paid plan.
        Schema::create('plan_voucher', function (Blueprint $table) {
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->primary(['voucher_id', 'plan_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('subscription_id')->constrained()->nullOnDelete();
            // Snapshot: the order keeps the code and discount even if the voucher is edited or deleted.
            $table->string('voucher_code', 40)->nullable()->after('voucher_id');
            $table->unsignedBigInteger('discount_amount')->default(0)->after('amount');
            $table->index(['voucher_id', 'status']);
        });

        // Existing installations: super admins get the new permission without re-running the seeder.
        $role = Role::query()->where('slug', RoleSlug::SuperAdmin->value)->first();

        if ($role !== null) {
            $permission = Permission::query()->updateOrCreate(['slug' => 'vouchers.manage'], ['name' => 'Manage vouchers', 'group' => 'admin']);
            $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        }
    }

    public function down(): void
    {
        Permission::query()->where('slug', 'vouchers.manage')->first()?->delete();

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['voucher_id', 'status']);
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn(['voucher_code', 'discount_amount']);
        });

        Schema::dropIfExists('plan_voucher');
        Schema::dropIfExists('vouchers');
    }
};
