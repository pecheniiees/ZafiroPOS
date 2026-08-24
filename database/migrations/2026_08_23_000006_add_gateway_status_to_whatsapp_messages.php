<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table): void {
            $table->string('status')->nullable()->index()->after('direction');
            $table->string('client_message_id')->nullable()->unique()->after('whatsapp_message_id');
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
        });
        Schema::create('whatsapp_gateway_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->uuid('event_id')->unique();
            $table->string('event')->index();
            $table->timestamp('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_gateway_events');
        Schema::table('whatsapp_messages', function (Blueprint $table): void {
            $table->dropColumn(['status', 'client_message_id', 'error_code', 'error_message']);
        });
    }
};
