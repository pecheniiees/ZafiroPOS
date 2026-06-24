<?php

use App\Models\CafeTable;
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
        Schema::create('cafe_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('zone', 80)->default('Основной зал');
            $table->unsignedTinyInteger('seats')->default(4);
            $table->string('status', 20)->default(CafeTable::STATUS_AVAILABLE);
            $table->string('shape', 20)->default(CafeTable::SHAPE_ROUND);
            $table->unsignedTinyInteger('x_position')->default(50);
            $table->unsignedTinyInteger('y_position')->default(50);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
            $table->index(['organization_id', 'zone']);
            $table->index(['organization_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cafe_tables');
    }
};
