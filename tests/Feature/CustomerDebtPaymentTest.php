<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerDebtPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_payment_is_allocated_from_the_oldest_debt(): void
    {
        [$user, $customer, $oldest, $middle, $newest] = $this->seedDebts();

        $this->actingAs($user)
            ->get('/customer')
            ->assertOk()
            ->assertSee('Terima Pembayaran', false);

        $this->actingAs($user)
            ->postJson('/customers/' . $customer->id . '/payments', ['amount' => 200000])
            ->assertOk()
            ->assertJsonPath('result.paid', 200000)
            ->assertJsonPath('result.remaining', 90000)
            ->assertJsonPath('customer.remaining_total', 90000);

        $this->assertNotNull($oldest->fresh()->paid_at);
        $this->assertSame(150000, (int) $oldest->fresh()->paid_amount);
        $this->assertNull($middle->fresh()->paid_at);
        $this->assertSame(50000, (int) $middle->fresh()->paid_amount);
        $this->assertNull($newest->fresh()->paid_at);
        $this->assertSame(0, (int) $newest->fresh()->paid_amount);

        $closeBook = $this->actingAs($user)
            ->getJson('/pos/close-book-data')
            ->assertOk()
            ->json();

        $this->assertSame(200000, (int) $closeBook['bayarUtang']);
        $this->assertSame(0, (int) $closeBook['totalUtang']);

        $this->actingAs($user)
            ->getJson('/riwayat/data?tanggal=' . now()->toDateString())
            ->assertOk()
            ->assertJsonPath('empty', false)
            ->assertJsonPath('totalPembayaranUtang', 200000);
    }

    public function test_same_day_partial_payment_reduces_remaining_utang_without_counting_as_bayar_utang(): void
    {
        $outletId = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create([
            'outlet_id' => $outletId,
            'email_verified_at' => now(),
        ]);

        $customer = Customer::query()->create([
            'name' => 'Mangne',
            'outlet_id' => $outletId,
        ]);

        $todayDebt = $this->makeDebt($outletId, $customer->id, 'DIG-TODAY', 150000, now());

        $this->actingAs($user)
            ->postJson('/customers/' . $customer->id . '/payments', ['amount' => 50000])
            ->assertOk();

        $this->assertSame(50000, (int) $todayDebt->fresh()->paid_amount);
        $this->assertNull($todayDebt->fresh()->paid_at);

        $closeBook = $this->actingAs($user)
            ->getJson('/pos/close-book-data')
            ->assertOk()
            ->json();

        $this->assertSame(100000, (int) $closeBook['totalUtang']);
        $this->assertSame(0, (int) $closeBook['bayarUtang']);
    }

    public function test_lunaskan_pays_only_the_remaining_balance_of_one_note(): void
    {
        [$user, $customer, $oldest] = $this->seedDebts();

        $this->actingAs($user)
            ->postJson('/customers/' . $customer->id . '/payments', ['amount' => 50000])
            ->assertOk();

        $this->actingAs($user)
            ->postJson('/customers/pay-debt/' . $oldest->id, ['type' => 'physical'])
            ->assertOk()
            ->assertJsonPath('customer.remaining_total', 140000);

        $this->assertNotNull($oldest->fresh()->paid_at);
        $this->assertSame(150000, (int) $oldest->fresh()->paid_amount);
        $this->assertDatabaseHas('debt_payments', [
            'debt_type' => 'physical',
            'debt_id' => $oldest->id,
            'amount' => 100000,
        ]);
    }

    public function test_payment_cannot_exceed_remaining_debt(): void
    {
        [$user, $customer] = $this->seedDebts();

        $this->actingAs($user)
            ->postJson('/customers/' . $customer->id . '/payments', ['amount' => 300000])
            ->assertStatus(422);
    }

    private function seedDebts(): array
    {
        $outletId = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create([
            'outlet_id' => $outletId,
            'email_verified_at' => now(),
        ]);

        $customer = Customer::query()->create([
            'name' => 'Mangne',
            'outlet_id' => $outletId,
        ]);

        $oldest = $this->makeDebt($outletId, $customer->id, 'DIG-OLD', 150000, now()->subDays(10));
        $middle = $this->makeDebt($outletId, $customer->id, 'DIG-MID', 100000, now()->subDays(5));
        $newest = $this->makeDebt($outletId, $customer->id, 'DIG-NEW', 40000, now()->subDay());

        return [$user, $customer, $oldest, $middle, $newest];
    }

    private function makeDebt(int $outletId, int $customerId, string $nota, int $amount, $createdAt): Transaction
    {
        $debt = Transaction::query()->create([
            'subtotal' => $amount,
            'paid_amount' => 0,
            'dibayar' => $amount,
            'kembalian' => 0,
            'nomor_nota' => $nota,
            'outlet_id' => $outletId,
            'is_lunas' => 0,
            'customer_id' => $customerId,
            'paid_at' => null,
        ]);

        $debt->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $debt->fresh();
    }
}
