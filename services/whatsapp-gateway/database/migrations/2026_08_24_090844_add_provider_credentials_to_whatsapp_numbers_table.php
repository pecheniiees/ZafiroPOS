<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('whatsapp_numbers', function (Blueprint $table) {
            $table->string('phone_number_id')->nullable()->change();
            $table->string('waba_id')->nullable()->change();
            $table->text('meta_access_token')->nullable()->change();
            $table->text('app_secret')->nullable()->change();
            $table->text('verify_token')->nullable()->change();
            $table->string('provider')->default('meta')->index()->after('name');
            $table->string('provider_instance_id')->nullable()->index()->after('provider');
            $table->text('provider_api_token')->nullable()->after('provider_instance_id');
            $table->text('provider_webhook_token')->nullable()->after('provider_api_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_numbers', function (Blueprint $table) {
            $table->dropColumn(['provider', 'provider_instance_id', 'provider_api_token', 'provider_webhook_token']);
        });
    }
};
