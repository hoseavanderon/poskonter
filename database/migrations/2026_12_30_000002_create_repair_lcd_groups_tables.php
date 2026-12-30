<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_lcd_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('repair_lcd_group_device', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_lcd_group_id')->constrained('repair_lcd_groups')->cascadeOnDelete();
            $table->foreignId('repair_device_id')->constrained('repair_devices')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['repair_lcd_group_id', 'repair_device_id'], 'repair_lcd_group_device_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_lcd_group_device');
        Schema::dropIfExists('repair_lcd_groups');
    }
};
