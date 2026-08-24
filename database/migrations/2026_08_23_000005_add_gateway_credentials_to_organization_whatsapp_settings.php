<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_whatsapp_settings', function (Blueprint $table): void {
            $table->text('gateway_api_key')->nullable()->after('access_token');
            $table->text('gateway_webhook_secret')->nullable()->after('gateway_api_key');
        });
    }

    public function down(): void
    {
        Schema::table('organization_whatsapp_settings', function (Blueprint $table): void {
            $table->dropColumn(['gateway_api_key', 'gateway_webhook_secret']);
        });
    }
};
