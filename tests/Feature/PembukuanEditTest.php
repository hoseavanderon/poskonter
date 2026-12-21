<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PembukuanEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_edit_cashbook_description_amount_and_wallet(): void
    {
        [$user, $cashbookId, $walletA, $walletB] = $this->seedCashbook();

        $this->actingAs($user)
            ->putJson('/cashbook/' . $cashbookId, [
                'deskripsi' => 'TF PAGI EDIT',
                'nominal' => 13000000,
                'cashbook_wallet_id' => $walletB,
            ])
            ->assertOk()
            ->assertJson([
                'id' => $cashbookId,
                'deskripsi' => 'TF PAGI EDIT',
                'nominal' => 13000000,
                'cashbook_wallet_id' => $walletB,
                'type' => 'IN',
            ]);

        $this->assertDatabaseHas('cashbooks', [
            'id' => $cashbookId,
            'deskripsi' => 'TF PAGI EDIT',
            'nominal' => 13000000,
            'cashbook_wallet_id' => $walletB,
            'type' => 'IN',
        ]);

        $this->assertDatabaseHas('cashbooks', [
            'id' => $cashbookId,
            'cashbook_wallet_id' => $walletB,
        ]);
        $this->assertNotEquals($walletA, $walletB);
    }

    public function test_cashbook_of_another_outlet_cannot_be_edited(): void
    {
        [$user, $cashbookId, $walletA] = $this->seedCashbook(outletName: 'Lain');

        $home = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->update(['outlet_id' => $home]);

        $this->actingAs($user)
            ->putJson('/cashbook/' . $cashbookId, [
                'deskripsi' => 'Tidak boleh',
                'nominal' => 1,
                'cashbook_wallet_id' => $walletA,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('cashbooks', [
            'id' => $cashbookId,
            'deskripsi' => 'TF PAGI',
            'nominal' => 12283000,
        ]);
    }

    public function test_cashbook_cannot_be_moved_to_another_outlet_wallet(): void
    {
        [$user, $cashbookId] = $this->seedCashbook();

        $otherOutlet = DB::table('outlets')->insertGetId([
            'name' => 'Lain',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $foreignWallet = DB::table('cashbook_wallets')->insertGetId([
            'cashbook_wallet' => 'Wallet Lain',
            'outlet_id' => $otherOutlet,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->putJson('/cashbook/' . $cashbookId, [
                'deskripsi' => 'TF PAGI',
                'nominal' => 12283000,
                'cashbook_wallet_id' => $foreignWallet,
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('cashbooks', [
            'id' => $cashbookId,
            'deskripsi' => 'TF PAGI',
            'nominal' => 12283000,
        ]);
    }

    private function seedCashbook(string $outletName = 'Utama'): array
    {
        $outletId = DB::table('outlets')->insertGetId([
            'name' => $outletName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $categoryId = DB::table('cashbook_categories')->insertGetId([
            'name' => 'Umum',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $walletA = DB::table('cashbook_wallets')->insertGetId([
            'cashbook_wallet' => 'Kas Tunai',
            'outlet_id' => $outletId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $walletB = DB::table('cashbook_wallets')->insertGetId([
            'cashbook_wallet' => 'Transfer',
            'outlet_id' => $outletId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $cashbookId = DB::table('cashbooks')->insertGetId([
            'deskripsi' => 'TF PAGI',
            'type' => 'IN',
            'nominal' => 12283000,
            'outlet_id' => $outletId,
            'cashbook_category_id' => $categoryId,
            'cashbook_wallet_id' => $walletA,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create([
            'outlet_id' => $outletId,
            'email_verified_at' => now(),
        ]);

        return [$user, $cashbookId, $walletA, $walletB];
    }
}
