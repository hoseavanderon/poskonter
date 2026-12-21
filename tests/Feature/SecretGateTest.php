<?php

namespace Tests\Feature;

use App\Support\HabitCalendar;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecretGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Schema::dropIfExists('secret_habit_marks');
        Schema::create('secret_habit_marks', function (Blueprint $table) {
            $table->id();
            $table->date('marked_on')->unique();
            $table->string('status', 8);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Schema::dropIfExists('secret_habit_marks');
        parent::tearDown();
    }

    public function test_secret_page_can_be_opened(): void
    {
        $this->get('/rahasia')
            ->assertOk()
            ->assertSee('Masukkan PIN')
            ->assertSee('Anda diizinkan masuk.')
            ->assertSee('TARGET 6 BULAN GA MAIN BIAR ......')
            ->assertDontSee('Balik warna');
    }

    public function test_wrong_pin_is_rejected(): void
    {
        $this->postJson('/rahasia/buka', ['pin' => '0000'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_correct_pin_unlocks_the_calendar(): void
    {
        $this->postJson('/rahasia/buka', ['pin' => '8421'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->get('/rahasia')
            ->assertOk()
            ->assertSee('Laporan');
    }

    public function test_marks_require_the_pin_session(): void
    {
        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-12',
            'status' => 'main',
        ])->assertForbidden();
    }

    public function test_a_day_can_be_marked_and_counted(): void
    {
        Carbon::setTestNow('2026-12-12');

        $this->postJson('/rahasia/buka', ['pin' => '8421'])->assertOk();

        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-12',
            'status' => 'main',
        ])->assertOk()->assertJsonPath('marks.2026-12-12', 'main');

        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-11',
            'status' => 'off',
        ])->assertOk();

        $report = HabitCalendar::report(HabitCalendar::marks(), Carbon::parse('2026-12-12'));

        $this->assertSame(1, $report['month']['main']);
        $this->assertSame(1, $report['month']['off']);
        $this->assertSame(1, $report['year']['main']);
        $this->assertSame(1, $report['year']['off']);
    }

    public function test_days_before_the_tenth_cannot_be_marked(): void
    {
        Carbon::setTestNow('2026-12-12');
        $this->postJson('/rahasia/buka', ['pin' => '8421'])->assertOk();

        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-09',
            'status' => 'main',
        ])->assertStatus(422);

        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-01',
            'status' => 'main',
        ])->assertStatus(422);
    }

    public function test_a_mark_on_the_first_of_december_is_cleared(): void
    {
        Carbon::setTestNow('2026-12-12');
        Storage::disk('local')->put(HabitCalendar::FILE, json_encode([
            '2026-12-01' => 'main',
            '2026-12-10' => 'off',
        ]));

        $this->assertSame(['2026-12-10' => 'off'], HabitCalendar::marks());
        $this->assertTrue(
            \App\Models\SecretHabitMark::query()->whereDate('marked_on', '2026-12-10')->where('status', 'off')->exists()
        );
        $this->assertFalse(
            \App\Models\SecretHabitMark::query()->whereDate('marked_on', '2026-12-01')->exists()
        );
        $this->assertFalse(Storage::disk('local')->exists(HabitCalendar::FILE));
    }

    public function test_a_saved_mark_is_shared_from_the_database(): void
    {
        Carbon::setTestNow('2026-12-12');
        $this->postJson('/rahasia/buka', ['pin' => '8421'])->assertOk();

        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-12',
            'status' => 'off',
        ])->assertOk();

        $this->assertTrue(
            \App\Models\SecretHabitMark::query()->whereDate('marked_on', '2026-12-12')->where('status', 'off')->exists()
        );
        $this->assertSame('off', HabitCalendar::marks()['2026-12-12']);
    }

    public function test_a_future_day_cannot_be_marked(): void
    {
        Carbon::setTestNow('2026-12-12');
        $this->postJson('/rahasia/buka', ['pin' => '8421'])->assertOk();

        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-13',
            'status' => 'off',
        ])->assertStatus(422);

        $this->postJson('/rahasia/catatan', [
            'date' => '2026-12-12',
            'status' => 'off',
        ])->assertOk()->assertJsonPath('marks.2026-12-12', 'off');
    }

    public function test_calendar_grows_past_2027(): void
    {
        Carbon::setTestNow('2026-12-12');
        $this->assertSame(2027, HabitCalendar::endYear());
        $this->assertFalse(HabitCalendar::contains('2026-12-09'));
        $this->assertTrue(HabitCalendar::contains('2026-12-10'));
        $this->assertTrue(HabitCalendar::contains('2027-12-31'));
        $this->assertFalse(HabitCalendar::contains('2026-11-30'));
        $this->assertFalse(HabitCalendar::contains('2028-01-01'));

        $this->assertTrue(HabitCalendar::editable('2026-12-12'));
        $this->assertFalse(HabitCalendar::editable('2026-12-13'));

        Carbon::setTestNow('2029-06-01');
        $this->assertSame(2029, HabitCalendar::endYear());
        $this->assertTrue(HabitCalendar::contains('2029-12-31'));
        $this->assertFalse(HabitCalendar::contains('2030-01-01'));
    }
}
