<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_change_variant_stock_from_the_pos(): void
    {
        [$user, $productId, $variantId] = $this->seedStock(2, 1);

        $this->actingAs($user)
            ->postJson('/pos/stock', [
                'product_id' => $productId,
                'attribute_value_id' => $variantId,
                'stok' => 5,
            ])
            ->assertOk()
            ->assertJson([
                'stok' => 5,
                'stock' => 6,
            ]);

        $this->assertDatabaseHas('product_attribute_values', [
            'id' => $variantId,
            'stok' => 5,
        ]);
        $this->assertDatabaseHas('inventory_histories', [
            'product_id' => $productId,
            'product_attribute_value_id' => $variantId,
            'type' => 'IN',
            'pcs' => 3,
            'keterangan' => 'Penyesuaian stok dari kasir',
        ]);
    }

    public function test_cashier_can_rename_a_product_from_the_pos(): void
    {
        [$user, $productId] = $this->seedStock(2, 1);

        $this->actingAs($user)
            ->postJson('/pos/product-name', [
                'product_id' => $productId,
                'name' => '  VCR AXIS   7 GB  ',
            ])
            ->assertOk()
            ->assertJson([
                'name' => 'VCR AXIS 7 GB',
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'name' => 'VCR AXIS 7 GB',
        ]);
    }

    public function test_cashier_can_change_a_product_barcode_from_the_pos(): void
    {
        [$user, $productId] = $this->seedStock(2, 1);

        $this->actingAs($user)
            ->postJson('/pos/product-barcode', [
                'product_id' => $productId,
                'barcode' => '  998877665544  ',
            ])
            ->assertOk()
            ->assertJson([
                'code' => '998877665544',
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'barcode' => '998877665544',
        ]);
    }

    public function test_duplicate_barcode_in_the_same_outlet_is_rejected(): void
    {
        [$user, $productId] = $this->seedStock(2, 1);

        DB::table('products')->insert([
            'name' => 'Produk lain',
            'barcode' => '111222333444',
            'category_id' => DB::table('products')->where('id', $productId)->value('category_id'),
            'sub_category_id' => DB::table('products')->where('id', $productId)->value('sub_category_id'),
            'brand_id' => DB::table('products')->where('id', $productId)->value('brand_id'),
            'modal' => '1000',
            'jual' => '2000',
            'minimal_stok' => 0,
            'outlet_id' => $user->outlet_id,
            'supplier_id' => DB::table('products')->where('id', $productId)->value('supplier_id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson('/pos/product-barcode', [
                'product_id' => $productId,
                'barcode' => '111222333444',
            ])
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Barcode sudah dipakai.',
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'barcode' => '364424830492',
        ]);
    }

    public function test_cashier_can_change_modal_and_selling_price_from_the_pos(): void
    {
        [$user, $productId] = $this->seedStock(2, 1);

        $this->actingAs($user)
            ->postJson('/pos/product-price', [
                'product_id' => $productId,
                'field' => 'modal',
                'amount' => 1500000,
            ])
            ->assertOk()
            ->assertJson([
                'modal' => 1500000,
                'price' => 1699000,
            ]);

        $this->actingAs($user)
            ->postJson('/pos/product-price', [
                'product_id' => $productId,
                'field' => 'jual',
                'amount' => 1750000,
            ])
            ->assertOk()
            ->assertJson([
                'modal' => 1500000,
                'price' => 1750000,
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'modal' => '1500000',
            'jual' => '1750000',
        ]);
    }

    public function test_product_price_of_another_outlet_cannot_be_changed(): void
    {
        [$user, $productId] = $this->seedStock(2, 1, outletName: 'Lain');

        $home = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->update(['outlet_id' => $home]);

        $this->actingAs($user)
            ->postJson('/pos/product-price', [
                'product_id' => $productId,
                'field' => 'jual',
                'amount' => 1,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'jual' => '1699000',
        ]);
    }

    public function test_product_barcode_of_another_outlet_cannot_be_changed(): void
    {
        [$user, $productId] = $this->seedStock(2, 1, outletName: 'Lain');

        $home = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->update(['outlet_id' => $home]);

        $this->actingAs($user)
            ->postJson('/pos/product-barcode', [
                'product_id' => $productId,
                'barcode' => '000111222333',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'barcode' => '364424830492',
        ]);
    }

    public function test_product_name_of_another_outlet_cannot_be_changed(): void
    {
        [$user, $productId] = $this->seedStock(2, 1, outletName: 'Lain');

        $home = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->update(['outlet_id' => $home]);

        $this->actingAs($user)
            ->postJson('/pos/product-name', [
                'product_id' => $productId,
                'name' => 'Nama lain',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'name' => 'Samsung A07',
        ]);
    }

    public function test_stock_of_another_outlet_cannot_be_changed(): void
    {
        [$user, $productId, $variantId] = $this->seedStock(2, 1, outletName: 'Lain');

        $home = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->update(['outlet_id' => $home]);

        $this->actingAs($user)
            ->postJson('/pos/stock', [
                'product_id' => $productId,
                'attribute_value_id' => $variantId,
                'stok' => 9,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('product_attribute_values', [
            'id' => $variantId,
            'stok' => 2,
        ]);
    }

    private function seedStock(int $first, int $second, string $outletName = 'Utama'): array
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
        $attributeId = DB::table('product_attributes')->insertGetId([
            'name' => 'Warna',
            'data_type' => 'varchar',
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
        $variantId = DB::table('product_attribute_values')->insertGetId([
            'product_id' => $productId,
            'product_attribute_id' => $attributeId,
            'attribute_value' => 'Hitam',
            'stok' => $first,
            'outlet_id' => $outletId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_attribute_values')->insert([
            'product_id' => $productId,
            'product_attribute_id' => $attributeId,
            'attribute_value' => 'Hijau',
            'stok' => $second,
            'outlet_id' => $outletId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create([
            'outlet_id' => $outletId,
            'email_verified_at' => now(),
        ]);

        return [$user, $productId, $variantId];
    }
}
