<?php

namespace App\Http\Controllers;

use App\Models\RepairBrand;
use App\Models\RepairDevice;
use App\Models\RepairServicePrice;
use App\Models\RepairServiceType;
use Illuminate\Http\Request;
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

    private function payload(): array
    {
        $brands = RepairBrand::query()->orderBy('brand')->get(['id', 'brand']);
        $types = RepairServiceType::query()->orderBy('id')->get(['id', 'name']);
        $devices = RepairDevice::query()
            ->with(['brand:id,brand', 'prices:id,repair_device_id,repair_service_type_id,price'])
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
                ];
            })
            ->values();

        return [
            'brands' => $brands,
            'types' => $types,
            'devices' => $devices,
        ];
    }
}
