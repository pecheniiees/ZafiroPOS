<?php

use App\Models\Organization;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::table('warehouse_items', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->dropUnique(['barcode']);
            $table->unique(['organization_id', 'barcode']);
        });

        Schema::table('warehouse_movements', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->index(['organization_id', 'type', 'created_at']);
        });

        Schema::table('pos_shifts', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->index(['organization_id', 'user_id', 'closed_at']);
        });

        Schema::table('pos_sales', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->index(['organization_id', 'created_at']);
        });

        Schema::table('role_page_accesses', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->dropUnique(['role', 'page']);
            $table->unique(['organization_id', 'role', 'page']);
        });

        $this->attachLegacyDataToDefaultOrganization();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('role_page_accesses', function (Blueprint $table) {
            $table->dropUnique(['organization_id', 'role', 'page']);
            $table->unique(['role', 'page']);
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('pos_sales', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'created_at']);
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('pos_shifts', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'user_id', 'closed_at']);
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('warehouse_movements', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'type', 'created_at']);
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('warehouse_items', function (Blueprint $table) {
            $table->dropUnique(['organization_id', 'barcode']);
            $table->unique('barcode');
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_id');
        });
    }

    private function attachLegacyDataToDefaultOrganization(): void
    {
        $hasLegacyData = DB::table('users')->exists()
            || DB::table('warehouse_items')->exists()
            || DB::table('warehouse_movements')->exists()
            || DB::table('pos_shifts')->exists()
            || DB::table('pos_sales')->exists()
            || DB::table('role_page_accesses')->exists();

        if (! $hasLegacyData) {
            return;
        }

        $organizationId = DB::table('organizations')->insertGetId([
            'name' => 'Default Organization',
            'slug' => 'default-organization-'.Str::lower(Str::random(6)),
            'plan' => Organization::PLAN_STARTER,
            'status' => Organization::STATUS_ACTIVE,
            'trial_ends_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['users', 'warehouse_items', 'warehouse_movements', 'pos_shifts', 'pos_sales', 'role_page_accesses'] as $table) {
            DB::table($table)->whereNull('organization_id')->update([
                'organization_id' => $organizationId,
            ]);
        }
    }
};
