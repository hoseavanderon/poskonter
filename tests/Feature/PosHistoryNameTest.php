<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosHistoryNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_today_history_includes_product_id_for_database_items(): void
    {
        [$user, $productId, $productDetailId] = $this->seedHistory();

        $this->actingAs($user)
            ->getJson('/pos/transactions/today')
            ->assertOk()
            ->assertJsonPath('transactions.0.details.0.product_id', $productId)
            ->assertJsonPath('transactions.0.details.0.id', $productDetailId)
            ->assertJsonPath('transactions.0.details.0.item_type', 'product')
            ->assertJsonPath('transactions.0.details.0.product', 'Samsung A07');
    }

    public function test_cashier_can_rename_a_manual_item_keterangan_from_history(): void
    {
        [$user, , , $manualDetailId] = $this->seedHistory();

        $this->actingAs($user)
            ->postJson('/pos/detail-name', [
                'detail_id' => $manualDetailId,
                'name' => '  Ganti LCD   Samsung  ',
            ])
            ->assertOk()
            ->assertJson([
                'name' => 'Ganti LCD Samsung',
            ]);

        $this->assertDatabaseHas('detail_transaction', [
            'id' => $manualDetailId,
            'manual_name' => 'Ganti LCD Samsung',
            'item_type' => 'service',
        ]);
    }

    public function test_product_history_item_cannot_be_renamed_as_manual_keterangan(): void
    {
        [$user, , $productDetailId] = $this->seedHistory();

        $this->actingAs($user)
            ->postJson('/pos/detail-name', [
                'detail_id' => $productDetailId,
                'name' => 'Nama palsu',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('detail_transaction', [
            'id' => $productDetailId,
            'manual_name' => null,
            'item_type' => 'product',
        ]);
    }

    public function test_manual_keterangan_of_another_outlet_cannot_be_changed(): void
    {
        [$user, , , $manualDetailId] = $this->seedHistory(outletName: 'Lain');

        $home = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->update(['outlet_id' => $home]);

        $this->actingAs($user)
            ->postJson('/pos/detail-name', [
                'detail_id' => $manualDetailId,
                'name' => 'Keterangan lain',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('detail_transaction', [
            'id' => $manualDetailId,
            'manual_name' => 'hp bekas samsung a07',
        ]);
    }

    public function test_empty_manual_keterangan_is_rejected(): void
    {
        [$user, , , $manualDetailId] = $this->seedHistory();

        $this->actingAs($user)
            ->postJson('/pos/detail-name', [
                'detail_id' => $manualDetailId,
                'name' => '   ',
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('detail_transaction', [
            'id' => $manualDetailId,
            'manual_name' => 'hp bekas samsung a07',
        ]);
    }

    private function seedHistory(string $outletName = 'Utama'): array
    {
        $outletId = DB::table('outlets')->insertGetId([
            'name' => $outletName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $categoryId = DB::table('categories')->insertGetId([
            'kode_category' => 'HP',
            'name' => 'Handphone',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subCategoryId = DB::table('sub_categories')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Bekas',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $brandId = DB::table('brands')->insertGetId([
            'name' => 'Samsung',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $supplierId = DB::table('suppliers')->insertGetId([
            'name' => 'Supplier',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'name' => 'Samsung A07',
            'barcode' => '364424830492',
            'category_id' => $categoryId,
            'sub_category_id' => $subCategoryId,
            'brand_id' => $brandId,
            'modal' => '1450000',
            'jual' => '1699000',
            'minimal_stok' => 1,
            'outlet_id' => $outletId,
            'supplier_id' => $supplierId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $transactionId = DB::table('transactions')->insertGetId([
            'subtotal' => '1665000',
            'dibayar' => '1665000',
            'kembalian' => '0',
            'nomor_nota' => 'TRX-01-TEST-0001',
            'outlet_id' => $outletId,
            'is_lunas' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $productDetailId = DB::table('detail_transaction')->insertGetId([
            'transaction_id' => $transactionId,
            'product_id' => $productId,
            'manual_name' => null,
            'item_type' => 'product',
            'qty' => 1,
            'harga_satuan' => '1650000',
            'subtotal' => '1650000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $manualDetailId = DB::table('detail_transaction')->insertGetId([
            'transaction_id' => $transactionId,
            'product_id' => null,
            'manual_name' => 'hp bekas samsung a07',
            'item_type' => 'service',
            'qty' => 1,
            'harga_satuan' => '15000',
            'subtotal' => '15000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create([
            'outlet_id' => $outletId,
            'email_verified_at' => now(),
        ]);

        return [$user, $productId, $productDetailId, $manualDetailId];
    }
}
