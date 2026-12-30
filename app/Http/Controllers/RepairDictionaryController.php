<?php

namespace App\Http\Controllers;

use App\Models\RepairBrand;
use App\Models\RepairDevice;
use App\Models\RepairDeviceLcdLabel;
use App\Models\RepairLcdAlias;
use App\Models\RepairLcdGroup;
use App\Models\RepairServicePrice;
use App\Models\RepairServiceType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RepairDictionaryController extends Controller
{
    public function index()
    {
        return response()->json($this->payload());
    }

    public function storeBrand(Request $request)
    {
        $data = $request->validate([
            'brand' => ['required', 'string', 'max:80', 'unique:repair_brand,brand'],
        ]);

        $brand = RepairBrand::create([
            'brand' => trim($data['brand']),
        ]);

        return response()->json([
            'brand' => $brand,
            'dictionary' => $this->payload(),
        ]);
    }

    public function updateBrand(Request $request, RepairBrand $repairBrand)
    {
        $data = $request->validate([
            'brand' => ['required', 'string', 'max:80', Rule::unique('repair_brand', 'brand')->ignore($repairBrand->id)],
        ]);

        $repairBrand->update([
            'brand' => trim($data['brand']),
        ]);

        return response()->json([
            'brand' => $repairBrand->fresh(),
            'dictionary' => $this->payload(),
        ]);
    }

    public function storeDevice(Request $request)
    {
        $data = $request->validate([
            'repair_brand_id' => ['nullable', 'integer', 'exists:repair_brand,id'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
        ]);

        $brandId = $data['repair_brand_id'] ?? null;
        if (! $brandId) {
            $brandName = trim((string) ($data['brand'] ?? ''));
            if ($brandName === '') {
                return response()->json(['message' => 'Brand HP wajib diisi.'], 422);
            }
            $brandId = RepairBrand::query()->firstOrCreate(['brand' => $brandName])->id;
        }

        $model = trim($data['model']);
        $exists = RepairDevice::query()
            ->where('repair_brand_id', $brandId)
            ->where('model', $model)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Tipe HP ini sudah ada.'], 422);
        }

        RepairDevice::create([
            'repair_brand_id' => $brandId,
            'model' => $model,
        ]);

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function updateDevice(Request $request, RepairDevice $repairDevice)
    {
        $data = $request->validate([
            'repair_brand_id' => ['nullable', 'integer', 'exists:repair_brand,id'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
        ]);

        $brandId = $data['repair_brand_id'] ?? $repairDevice->repair_brand_id;
        if (! empty($data['brand'])) {
            $brandId = RepairBrand::query()->firstOrCreate(['brand' => trim($data['brand'])])->id;
        }

        $model = trim($data['model']);
        $exists = RepairDevice::query()
            ->where('repair_brand_id', $brandId)
            ->where('model', $model)
            ->where('id', '!=', $repairDevice->id)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Tipe HP ini sudah ada.'], 422);
        }

        $repairDevice->update([
            'repair_brand_id' => $brandId,
            'model' => $model,
        ]);

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function storeType(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:repair_services_type,name'],
        ]);

        RepairServiceType::create([
            'name' => trim($data['name']),
        ]);

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function updateType(Request $request, RepairServiceType $repairServiceType)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('repair_services_type', 'name')->ignore($repairServiceType->id)],
        ]);

        $repairServiceType->update([
            'name' => trim($data['name']),
        ]);

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function savePrice(Request $request)
    {
        $data = $request->validate([
            'repair_device_id' => ['required', 'integer', 'exists:repair_devices,id'],
            'repair_service_type_id' => ['required', 'integer', 'exists:repair_services_type,id'],
            'price' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($data['price'] === null) {
            RepairServicePrice::query()
                ->where('repair_device_id', $data['repair_device_id'])
                ->where('repair_service_type_id', $data['repair_service_type_id'])
                ->delete();
        } else {
            RepairServicePrice::query()->updateOrCreate(
                [
                    'repair_device_id' => $data['repair_device_id'],
                    'repair_service_type_id' => $data['repair_service_type_id'],
                ],
                ['price' => $data['price']]
            );
        }

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function saveLcdLabels(Request $request, RepairDevice $repairDevice)
    {
        $data = $request->validate([
            'labels' => ['present', 'array'],
            'labels.*' => ['required', 'string', 'max:80'],
        ]);

        $repairDevice->loadMissing('brand:id,brand');

        $labels = [];
        $seen = [];
        $selfKeys = $this->deviceKeys($repairDevice);

        foreach ($data['labels'] as $label) {
            $label = trim(preg_replace('/\s+/', ' ', (string) $label) ?? '');
            $key = mb_strtolower($label);
            if ($label === '' || isset($seen[$key]) || in_array($key, $selfKeys, true)) {
                continue;
            }
            $seen[$key] = true;
            $labels[] = $label;
        }

        DB::transaction(function () use ($repairDevice, $labels) {
            $keep = [];
            foreach ($labels as $label) {
                $row = RepairDeviceLcdLabel::query()
                    ->where('repair_device_id', $repairDevice->id)
                    ->get()
                    ->first(fn (RepairDeviceLcdLabel $item) => mb_strtolower($item->label) === mb_strtolower($label));

                if ($row) {
                    $row->update(['label' => $label]);
                } else {
                    $row = RepairDeviceLcdLabel::query()->create([
                        'repair_device_id' => $repairDevice->id,
                        'label' => $label,
                    ]);
                }
                $keep[] = $row->id;
            }

            RepairDeviceLcdLabel::query()
                ->where('repair_device_id', $repairDevice->id)
                ->when($keep, fn ($query) => $query->whereNotIn('id', $keep), fn ($query) => $query)
                ->delete();

            $this->syncMatchingDeviceLabels($repairDevice, $labels);
        });

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function storeLcdGroup(Request $request)
    {
        $data = $this->validatedLcdGroup($request);

        DB::transaction(function () use ($data) {
            $group = $this->groupForLabels($data['labels']) ?? RepairLcdGroup::create([
                'name' => $data['name'],
                'note' => $data['note'],
            ]);

            $this->syncLcdGroup($group, $data);
        });

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function updateLcdGroup(Request $request, RepairLcdGroup $repairLcdGroup)
    {
        $data = $this->validatedLcdGroup($request);

        DB::transaction(function () use ($repairLcdGroup, $data) {
            $this->syncLcdGroup($repairLcdGroup, $data);
        });

        return response()->json(['dictionary' => $this->payload()]);
    }

    public function destroyLcdGroup(RepairLcdGroup $repairLcdGroup)
    {
        $repairLcdGroup->delete();

        return response()->json(['dictionary' => $this->payload()]);
    }

    private function validatedLcdGroup(Request $request): array
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:160'],
            'labels' => ['required', 'array', 'min:2'],
            'labels.*' => ['required', 'string', 'max:80'],
        ], [
            'labels.required' => 'Ketik minimal 2 tipe HP.',
            'labels.min' => 'Ketik minimal 2 tipe HP.',
        ]);

        $labels = [];
        $seen = [];
        foreach ($data['labels'] as $label) {
            $label = trim(preg_replace('/\s+/', ' ', (string) $label) ?? '');
            $key = mb_strtolower($label);
            if ($label === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $labels[] = $label;
        }

        if (count($labels) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'labels' => 'Ketik minimal 2 tipe HP.',
            ]);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $note = trim((string) ($data['note'] ?? ''));

        return [
            'name' => $name === '' ? null : $name,
            'note' => $note === '' ? null : $note,
            'labels' => $labels,
        ];
    }

    private function groupForLabels(array $labels): ?RepairLcdGroup
    {
        $keys = array_map(fn (string $label) => mb_strtolower($label), $labels);
        $groupIds = RepairLcdAlias::query()
            ->get(['repair_lcd_group_id', 'label'])
            ->filter(fn (RepairLcdAlias $alias) => in_array(mb_strtolower($alias->label), $keys, true))
            ->pluck('repair_lcd_group_id')
            ->unique()
            ->values();

        if ($groupIds->isEmpty()) {
            return null;
        }

        $keepId = (int) $groupIds->first();
        $extraIds = $groupIds->slice(1)->all();
        if ($extraIds) {
            RepairLcdGroup::query()->whereIn('id', $extraIds)->delete();
        }

        return RepairLcdGroup::query()->find($keepId);
    }

    private function syncLcdGroup(RepairLcdGroup $group, array $data): void
    {
        if (($data['name'] ?? null) !== null || ($data['note'] ?? null) !== null) {
            $group->update([
                'name' => $data['name'] ?? $group->name,
                'note' => $data['note'] ?? $group->note,
            ]);
        }

        $devices = $this->devicesByLabel();
        $keep = [];
        $deviceIds = [];

        foreach ($data['labels'] as $label) {
            $device = $devices[mb_strtolower($label)] ?? null;
            $alias = RepairLcdAlias::query()
                ->where('repair_lcd_group_id', $group->id)
                ->get()
                ->first(fn (RepairLcdAlias $row) => mb_strtolower($row->label) === mb_strtolower($label));

            if ($alias) {
                $alias->update([
                    'label' => $label,
                    'repair_device_id' => $device?->id,
                ]);
            } else {
                $alias = RepairLcdAlias::query()->create([
                    'repair_lcd_group_id' => $group->id,
                    'label' => $label,
                    'repair_device_id' => $device?->id,
                ]);
            }

            $keep[] = $alias->id;
            if ($device) {
                $deviceIds[] = $device->id;
            }
        }

        RepairLcdAlias::query()
            ->where('repair_lcd_group_id', $group->id)
            ->whereNotIn('id', $keep)
            ->delete();

        $group->devices()->sync(array_values(array_unique($deviceIds)));

        $labelKeys = array_map(fn (string $label) => mb_strtolower($label), $data['labels']);
        $otherGroups = RepairLcdAlias::query()
            ->where('repair_lcd_group_id', '!=', $group->id)
            ->get(['repair_lcd_group_id', 'label'])
            ->filter(fn (RepairLcdAlias $alias) => in_array(mb_strtolower($alias->label), $labelKeys, true))
            ->pluck('repair_lcd_group_id')
            ->unique()
            ->all();

        foreach ($otherGroups as $otherId) {
            $other = RepairLcdGroup::query()->with('aliases')->find($otherId);
            if (!$other) {
                continue;
            }
            foreach ($other->aliases as $alias) {
                $exists = RepairLcdAlias::query()
                    ->where('repair_lcd_group_id', $group->id)
                    ->get()
                    ->contains(fn (RepairLcdAlias $row) => mb_strtolower($row->label) === mb_strtolower($alias->label));
                if ($exists) {
                    continue;
                }
                RepairLcdAlias::query()->create([
                    'repair_lcd_group_id' => $group->id,
                    'label' => $alias->label,
                    'repair_device_id' => $alias->repair_device_id,
                ]);
            }
            $other->delete();
        }

        $mergedDeviceIds = RepairLcdAlias::query()
            ->where('repair_lcd_group_id', $group->id)
            ->pluck('repair_device_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $group->devices()->sync($mergedDeviceIds);
    }

    private function deviceKeys(RepairDevice $device): array
    {
        $device->loadMissing('brand:id,brand');
        $label = trim(($device->brand?->brand ?? '') . ' ' . $device->model);

        return array_values(array_unique(array_filter([
            mb_strtolower($label),
            mb_strtolower(trim((string) $device->model)),
        ])));
    }

    private function syncMatchingDeviceLabels(RepairDevice $source, array $labels): void
    {
        $sourceLabel = trim(($source->brand?->brand ?? '') . ' ' . $source->model);
        $devices = RepairDevice::query()->with('brand:id,brand')->get();

        foreach ($labels as $label) {
            $match = $devices->first(function (RepairDevice $device) use ($label, $source) {
                if ((int) $device->id === (int) $source->id) {
                    return false;
                }
                return in_array(mb_strtolower($label), $this->deviceKeys($device), true);
            });

            if (!$match || $sourceLabel === '') {
                continue;
            }

            $exists = RepairDeviceLcdLabel::query()
                ->where('repair_device_id', $match->id)
                ->get()
                ->contains(fn (RepairDeviceLcdLabel $row) => mb_strtolower($row->label) === mb_strtolower($sourceLabel));

            if (!$exists) {
                RepairDeviceLcdLabel::query()->create([
                    'repair_device_id' => $match->id,
                    'label' => $sourceLabel,
                ]);
            }
        }
    }

    private function devicesByLabel(): array
    {
        $map = [];
        RepairDevice::query()->with('brand:id,brand')->get()->each(function (RepairDevice $device) use (&$map) {
            $label = trim(($device->brand?->brand ?? '') . ' ' . $device->model);
            foreach ([$label, $device->model] as $candidate) {
                $key = mb_strtolower(trim((string) $candidate));
                if ($key !== '' && !isset($map[$key])) {
                    $map[$key] = $device;
                }
            }
        });

        return $map;
    }

    private function payload(): array
    {
        $brands = RepairBrand::query()->orderBy('brand')->get(['id', 'brand']);
        $types = RepairServiceType::query()->orderBy('id')->get(['id', 'name']);
        $devices = RepairDevice::query()
            ->with(['brand:id,brand', 'prices:id,repair_device_id,repair_service_type_id,price', 'lcdLabels'])
            ->orderBy('id')
            ->get()
            ->map(function (RepairDevice $device) {
                return [
                    'id' => $device->id,
                    'repair_brand_id' => $device->repair_brand_id,
                    'brand' => $device->brand?->brand ?? '',
                    'model' => $device->model,
                    'prices' => $device->prices->mapWithKeys(fn (RepairServicePrice $price) => [
                        (string) $price->repair_service_type_id => (int) $price->price,
                    ]),
                    'lcd_labels' => $device->lcdLabels
                        ->sortBy(fn (RepairDeviceLcdLabel $label) => mb_strtolower($label->label))
                        ->values()
                        ->map(fn (RepairDeviceLcdLabel $label) => [
                            'id' => $label->id,
                            'label' => $label->label,
                        ]),
                ];
            })
            ->values();

        $devicesByLabel = $this->devicesByLabel();

        $lcdGroups = RepairLcdGroup::query()
            ->with(['devices.brand:id,brand', 'aliases'])
            ->orderBy('id')
            ->get()
            ->map(function (RepairLcdGroup $group) use ($devicesByLabel) {
                $aliases = $group->aliases
                    ->sortBy(fn (RepairLcdAlias $alias) => mb_strtolower($alias->label))
                    ->values()
                    ->map(function (RepairLcdAlias $alias) use ($devicesByLabel) {
                        $device = $devicesByLabel[mb_strtolower($alias->label)] ?? null;

                        return [
                            'id' => $alias->id,
                            'label' => $alias->label,
                            'repair_device_id' => $device?->id ?? $alias->repair_device_id,
                        ];
                    });

                if ($aliases->isEmpty()) {
                    $aliases = $group->devices
                        ->map(function (RepairDevice $device) {
                            return [
                                'id' => 'device-' . $device->id,
                                'label' => trim(($device->brand?->brand ?? '') . ' ' . $device->model),
                                'repair_device_id' => $device->id,
                            ];
                        })
                        ->values();
                }

                $linkedIds = $aliases->pluck('repair_device_id')->filter()->unique()->all();
                $devices = RepairDevice::query()
                    ->with('brand:id,brand')
                    ->whereIn('id', $linkedIds ?: [0])
                    ->get()
                    ->sortBy(fn (RepairDevice $device) => strtolower(($device->brand?->brand ?? '') . ' ' . $device->model))
                    ->values()
                    ->map(fn (RepairDevice $device) => [
                        'id' => $device->id,
                        'repair_brand_id' => $device->repair_brand_id,
                        'brand' => $device->brand?->brand ?? '',
                        'model' => $device->model,
                    ]);

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'note' => $group->note,
                    'devices' => $devices,
                    'aliases' => $aliases,
                ];
            })
            ->values();

        return [
            'brands' => $brands,
            'types' => $types,
            'devices' => $devices,
            'lcd_groups' => $lcdGroups,
        ];
    }
}
