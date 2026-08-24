<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_whatsapp_settings', function (Blueprint $table): void {
            $table->string('phone_number_id')->nullable()->change();
            $table->text('app_secret')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('organization_whatsapp_settings', function (Blueprint $table): void {
            $table->string('phone_number_id')->nullable(false)->change();
            $table->text('app_secret')->nullable(false)->change();
        });
    }
};
