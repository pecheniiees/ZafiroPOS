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
        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('waba_id')->unique();
            $table->string('business_id')->nullable()->index();
            $table->string('status')->default('active')->index();
            $table->timestamps();
        });
        Schema::table('whatsapp_numbers', function (Blueprint $table) {
            $table->foreignId('whatsapp_account_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_numbers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('whatsapp_account_id');
        });
        Schema::dropIfExists('whatsapp_accounts');
    }
};
