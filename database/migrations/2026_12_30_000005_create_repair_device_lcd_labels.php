<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_device_lcd_labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_device_id')->constrained('repair_devices')->cascadeOnDelete();
            $table->string('label', 80);
            $table->timestamps();
            $table->unique(['repair_device_id', 'label'], 'repair_device_lcd_label_unique');
        });

        if (!Schema::hasTable('repair_lcd_aliases')) {
            return;
        }

        $devices = DB::table('repair_devices')
            ->leftJoin('repair_brand', 'repair_brand.id', '=', 'repair_devices.repair_brand_id')
            ->get(['repair_devices.id', 'repair_brand.brand', 'repair_devices.model']);

        $deviceByLabel = [];
        foreach ($devices as $device) {
            $full = mb_strtolower(trim(($device->brand ?? '') . ' ' . $device->model));
            $model = mb_strtolower(trim((string) $device->model));
            if ($full !== '') {
                $deviceByLabel[$full] = $device->id;
            }
            if ($model !== '' && !isset($deviceByLabel[$model])) {
                $deviceByLabel[$model] = $device->id;
            }
        }

        $aliases = DB::table('repair_lcd_aliases')->orderBy('id')->get();
        $byGroup = [];
        foreach ($aliases as $alias) {
            $byGroup[$alias->repair_lcd_group_id][] = $alias;
        }

        $now = now();
        $seen = [];

        foreach ($byGroup as $groupAliases) {
            $ownerIds = [];
            foreach ($groupAliases as $alias) {
                $deviceId = $alias->repair_device_id ?: ($deviceByLabel[mb_strtolower(trim($alias->label))] ?? null);
                if ($deviceId) {
                    $ownerIds[] = (int) $deviceId;
                }
            }
            $ownerIds = array_values(array_unique($ownerIds));

            foreach ($ownerIds as $ownerId) {
                foreach ($groupAliases as $alias) {
                    $label = trim((string) $alias->label);
                    $aliasDeviceId = $alias->repair_device_id ?: ($deviceByLabel[mb_strtolower($label)] ?? null);
                    if ($label === '' || (int) $aliasDeviceId === $ownerId) {
                        continue;
                    }
                    $key = $ownerId . '|' . mb_strtolower($label);
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    DB::table('repair_device_lcd_labels')->insert([
                        'repair_device_id' => $ownerId,
                        'label' => $label,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_device_lcd_labels');
    }
};
