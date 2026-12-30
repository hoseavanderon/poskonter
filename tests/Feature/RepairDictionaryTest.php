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
            ->assertSee('Klik + Brand atau + Servis untuk menambah', false)
            ->assertSee('kamus-brand-pill', false)
            ->assertSee('onBrandOptionDblClick(brand)', false)
            ->assertSee('Klik dua kali untuk ubah nama brand', false)
            ->assertSee('Tambah tipe HP', false)
            ->assertSee('Persamaan LCD', false)
            ->assertDontSee('Klik dua kali untuk menambah tipe HP', false)
            ->assertSee('deviceLabel(device)', false)
            ->assertSee('x-text="deviceLabel(device)"', false)
            ->assertDontSee('<th>Brand</th>', false)
            ->assertSee('saveLcdGroup()', false)
            ->assertSee('lcdPickerGroups', false)
            ->assertSee('lcdGroupBrandSections(group)', false)
            ->assertSee('kamus-lcd-search-icon', false)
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
            ->postJson('/kamus-service/lcd-groups', [
                'name' => 'LCD Y series',
                'note' => 'Bisa saling tukar',
                'device_ids' => [$deviceId, $secondDeviceId],
            ])
            ->assertOk()
            ->assertJsonPath('dictionary.lcd_groups.0.name', 'LCD Y series')
            ->assertJsonCount(2, 'dictionary.lcd_groups.0.devices');

        $this->actingAs($user)
            ->postJson('/kamus-service/lcd-groups', [
                'device_ids' => [$deviceId],
            ])
            ->assertStatus(422);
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
