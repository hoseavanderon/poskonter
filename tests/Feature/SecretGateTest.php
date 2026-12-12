<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecretGateTest extends TestCase
{
    public function test_secret_page_can_be_opened(): void
    {
        $this->get('/rahasia')
            ->assertOk()
            ->assertSee('Masukkan PIN')
            ->assertSee('Selamat datang');
    }

    public function test_wrong_pin_is_rejected(): void
    {
        $this->postJson('/rahasia/buka', ['pin' => '0000'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_correct_pin_unlocks_the_room(): void
    {
        $this->postJson('/rahasia/buka', ['pin' => '8421'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->get('/rahasia')
            ->assertOk()
            ->assertSee('Ruang pribadi');
    }
}
