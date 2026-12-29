<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RiwayatChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_page_shows_chart_tab_beside_daily_tab(): void
    {
        $user = $this->seedHistory();

        $this->actingAs($user)
            ->get('/riwayat')
            ->assertOk()
            ->assertSee('Per tanggal', false)
            ->assertSee('Grafik', false)
            ->assertSee("openHistoryTab('grafik')", false)
            ->assertSee('Grafik per tanggal', false)
            ->assertSee("selectChartSeries('produk')", false)
            ->assertSee('hist-chart-pill', false)
            ->assertSee('animateDailyChart', false)
            ->assertSee('histChartDraw', false)
            ->assertSee("isDailyPeak(day, 'produk')", false)
            ->assertSee("isDailyPeak(day, 'digital')", false)
            ->assertSee("isDailyPeak(day, 'tarik')", false)
            ->assertSee("isDailyPeak(day, 'tf')", false)
            ->assertSee('Penjualan produk terbanyak', false)
            ->assertDontSee('toggleChartSeries', false);
    }

    public function test_daily_summary_endpoint_returns_sales_for_the_chart(): void
    {
        $user = $this->seedHistory();
        $today = now()->toDateString();

        $this->actingAs($user)
            ->get('/riwayat/harian?from=' . $today . '&to=' . $today)
            ->assertOk()
            ->assertJsonPath('days.0.date', $today)
            ->assertJsonPath('days.0.total_penjualan', 150000)
            ->assertJsonPath('days.0.jumlah_transaksi', 1);
    }

    private function seedHistory(): User
    {
        if (! Schema::hasColumn('transactions', 'deleted_at')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        $outletId = DB::table('outlets')->insertGetId([
            'name' => 'Utama',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create([
            'outlet_id' => $outletId,
            'role' => 'Kasir',
            'email_verified_at' => now(),
        ]);

        DB::table('transactions')->insert([
            'subtotal' => '150000',
            'dibayar' => '150000',
            'kembalian' => '0',
            'nomor_nota' => 'NT-CHART-1',
            'outlet_id' => $outletId,
            'is_lunas' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }
}
