<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_whatsapp_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone_number_id')->unique();
            $table->string('business_account_id')->nullable();
            $table->string('display_phone_number')->nullable();
            $table->text('verify_token');
            $table->text('app_secret');
            $table->text('access_token')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_whatsapp_settings');
    }
};
