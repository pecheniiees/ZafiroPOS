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
        Schema::create('role_page_accesses', function (Blueprint $table) {
            $table->id();
            $table->string('role', 40);
            $table->string('page', 80);
            $table->boolean('allowed')->default(true);
            $table->timestamps();

            $table->unique(['role', 'page']);
            $table->index(['page', 'allowed']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_page_accesses');
    }
};
