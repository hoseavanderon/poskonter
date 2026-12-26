<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_brand', function (Blueprint $table) {
            $table->id();
            $table->string('brand');
            $table->timestamps();
            $table->unique('brand');
        });

        Schema::create('repair_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_brand_id')->constrained('repair_brand')->cascadeOnDelete();
            $table->string('model');
            $table->timestamps();
            $table->unique(['repair_brand_id', 'model']);
        });

        Schema::create('repair_services_type', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
            $table->unique('name');
        });

        Schema::create('repair_service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_device_id')->constrained('repair_devices')->cascadeOnDelete();
            $table->foreignId('repair_service_type_id')->constrained('repair_services_type')->cascadeOnDelete();
            $table->unsignedInteger('price')->default(0);
            $table->timestamps();
            $table->unique(['repair_device_id', 'repair_service_type_id'], 'repair_price_device_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_service_prices');
        Schema::dropIfExists('repair_services_type');
        Schema::dropIfExists('repair_devices');
        Schema::dropIfExists('repair_brand');
    }
};
