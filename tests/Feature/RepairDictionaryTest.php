<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RepairDictionaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_build_and_edit_the_service_dictionary(): void
    {
        $user = $this->cashier();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Kamus Service', false)
            ->assertSee("key === '4' ? 'kamus'", false)
            ->assertSee('Cari cepat dengan tombol /', false)
            ->assertSee('Tambah Tipe HP', false)
            ->assertSee('Persamaan LCD', false)
            ->assertSee('Ketik tipe HP, merek, atau persamaan LCD', false)
            ->assertSee('deviceLabel(device)', false)
            ->assertSee('x-text="deviceLabel(device)"', false)
            ->assertDontSee('<th>Brand</th>', false)
            ->assertSee('saveLcdPair()', false)
            ->assertSee('Ketik tipe HP, lalu spasi 2 kali', false)
            ->assertSee('Reset Pencarian & Filter', false)
            ->assertSee('kamus-switch-pill', false)
            ->assertSee('syncViewSwitch', false)
            ->assertSee('kamus-select-btn', false)
            ->assertSee('priceDensity()', false)
            ->assertDontSee('<select x-model="modal.brandId">', false)
            ->assertDontSee('Harga Ganti LCD, opsional', false)
            ->assertDontSee('Rp ×1.000', false)
            ->assertDontSee('Catatan, opsional', false);

        $this->actingAs($user)
            ->postJson('/kamus-service/brands', ['brand' => 'Vivo'])
            ->assertOk()
            ->assertJsonPath('dictionary.brands.0.brand', 'Vivo');

        $brandId = $this->actingAs($user)->getJson('/kamus-service')->json('brands.0.id');

        $this->actingAs($user)
            ->postJson('/kamus-service/types', ['name' => 'Ganti LCD'])
            ->assertOk();

        $this->actingAs($user)
            ->postJson('/kamus-service/devices', [
                'repair_brand_id' => $brandId,
                'model' => 'Y20',
            ])
            ->assertOk()
            ->assertJsonPath('dictionary.devices.0.model', 'Y20');

        $deviceId = $this->actingAs($user)->getJson('/kamus-service')->json('devices.0.id');
        $typeId = $this->actingAs($user)->getJson('/kamus-service')->json('types.0.id');

        $this->actingAs($user)
            ->putJson('/kamus-service/prices', [
                'repair_device_id' => $deviceId,
                'repair_service_type_id' => $typeId,
                'price' => 300,
            ])
            ->assertOk()
            ->assertJsonPath('dictionary.devices.0.prices.' . $typeId, 300);

        $this->actingAs($user)
            ->patchJson('/kamus-service/devices/' . $deviceId, [
                'repair_brand_id' => $brandId,
                'model' => 'Y21',
            ])
            ->assertOk()
            ->assertJsonPath('dictionary.devices.0.model', 'Y21');

        $this->actingAs($user)
            ->postJson('/kamus-service/devices', [
                'repair_brand_id' => $brandId,
                'model' => 'Y20',
            ])
            ->assertOk();

        $secondDeviceId = $this->actingAs($user)
            ->getJson('/kamus-service')
            ->json('devices.1.id');

        $this->actingAs($user)
            ->putJson('/kamus-service/devices/' . $deviceId . '/lcd-labels', [
                'labels' => ['Infinix Smart 10', 'smart 10 plus', 'Tipe ketikan sendiri'],
            ])
            ->assertOk()
            ->assertJsonCount(3, 'dictionary.devices.0.lcd_labels')
            ->assertJsonPath('dictionary.devices.0.lcd_labels.0.label', 'Infinix Smart 10');

        $this->actingAs($user)
            ->putJson('/kamus-service/devices/' . $deviceId . '/lcd-labels', [
                'labels' => [],
            ])
            ->assertOk()
            ->assertJsonCount(0, 'dictionary.devices.0.lcd_labels');
    }

    public function test_github_deploy_runs_migrations(): void
    {
        $workflow = file_get_contents(base_path('.github/workflows/deploy.yml'));

        $this->assertNotFalse($workflow);
        $this->assertStringContainsString('artisan migrate --force', $workflow);
    }

    private function cashier(): User
    {
        $outletId = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::factory()->create([
            'outlet_id' => $outletId,
            'role' => 'Kasir',
            'email_verified_at' => now(),
        ]);
    }
}
