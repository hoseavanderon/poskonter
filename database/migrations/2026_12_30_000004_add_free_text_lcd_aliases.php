<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_lcd_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_lcd_group_id')->constrained('repair_lcd_groups')->cascadeOnDelete();
            $table->string('label', 80);
            $table->foreignId('repair_device_id')->nullable()->constrained('repair_devices')->nullOnDelete();
            $table->timestamps();
            $table->unique(['repair_lcd_group_id', 'label'], 'repair_lcd_alias_group_label_unique');
        });

        $rows = DB::table('repair_lcd_group_device')
            ->join('repair_devices', 'repair_devices.id', '=', 'repair_lcd_group_device.repair_device_id')
            ->leftJoin('repair_brand', 'repair_brand.id', '=', 'repair_devices.repair_brand_id')
            ->orderBy('repair_lcd_group_device.id')
            ->get([
                'repair_lcd_group_device.repair_lcd_group_id',
                'repair_lcd_group_device.repair_device_id',
                'repair_brand.brand',
                'repair_devices.model',
            ]);

        $now = now();
        $seen = [];

        foreach ($rows as $row) {
            $label = trim(trim((string) $row->brand) . ' ' . trim((string) $row->model));
            if ($label === '') {
                continue;
            }

            $key = $row->repair_lcd_group_id . '|' . mb_strtolower($label);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            DB::table('repair_lcd_aliases')->insert([
                'repair_lcd_group_id' => $row->repair_lcd_group_id,
                'label' => $label,
                'repair_device_id' => $row->repair_device_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_lcd_aliases');
    }
};
