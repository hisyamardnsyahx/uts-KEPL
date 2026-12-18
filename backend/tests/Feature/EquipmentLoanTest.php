<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Tugas 8, langkah 4 (tes dulu): tes ini ditulis SEBELUM kode
// fiturnya, dari acceptance criteria di PRD.md. Saat pertama
// dijalankan tes ini merah karena endpoint /api/equipment-loans
// belum ada. Tes ini tidak diubah supaya hijau; kodenya yang
// ditulis sampai tesnya lolos.
class EquipmentLoanTest extends TestCase
{
    use RefreshDatabase;

    private function alat(array $atribut = []): Equipment
    {
        return Equipment::create(array_merge([
            'name' => 'Osiloskop',
            'code' => 'LAB-OSC-01',
            'category' => 'Elektronik',
            'quantity' => 2,
            'condition' => 'baik',
            'location' => 'Lemari A',
        ], $atribut));
    }

    private function payload(Equipment $alat, array $atribut = []): array
    {
        return array_merge([
            'equipment_id' => $alat->id,
            'borrower_name' => 'Budi Santoso',
            'quantity' => 1,
            'due_at' => now()->addDays(7)->toIso8601String(),
        ], $atribut);
    }

    public function test_tanpa_token_ditolak_401(): void
    {
        $this->postJson('/api/equipment-loans', [])->assertStatus(401);
        $this->getJson('/api/equipment-loans')->assertStatus(401);
    }

    public function test_peminjaman_berhasil_201_dan_muncul_di_daftar(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $alat = $this->alat();

        $this->postJson('/api/equipment-loans', $this->payload($alat))
            ->assertStatus(201)
            ->assertJsonPath('data.borrower_name', 'Budi Santoso')
            ->assertJsonPath('data.returned_at', null);

        $this->getJson('/api/equipment-loans')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_melebihi_stok_tersedia_ditolak_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $alat = $this->alat(['quantity' => 2]);

        // Pinjam 2 (habis), lalu pinjam 1 lagi: quantity masih 2,
        // tetapi stok tersedia sudah 0.
        $this->postJson('/api/equipment-loans', $this->payload($alat, ['quantity' => 2]))
            ->assertStatus(201);
        $this->postJson('/api/equipment-loans', $this->payload($alat, [
            'borrower_name' => 'Sari',
            'quantity' => 1,
        ]))->assertStatus(422);
    }

    public function test_alat_rusak_tidak_bisa_dipinjam_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $alat = $this->alat(['condition' => 'rusak', 'quantity' => 5]);

        $this->postJson('/api/equipment-loans', $this->payload($alat))
            ->assertStatus(422);
    }

    public function test_peminjaman_keempat_ditolak_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $alat = $this->alat(['quantity' => 10]);

        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/equipment-loans', $this->payload($alat))
                ->assertStatus(201);
        }
        // Permintaan ke-4 dari peminjam yang sama ditolak.
        $this->postJson('/api/equipment-loans', $this->payload($alat))
            ->assertStatus(422);
    }

    public function test_pengembalian_mencatat_returned_at_dan_kedua_kali_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $alat = $this->alat();
        $id = $this->postJson('/api/equipment-loans', $this->payload($alat))
            ->assertStatus(201)
            ->json('data.id');

        $this->postJson("/api/equipment-loans/{$id}/return")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $id);
        $this->assertNotNull(EquipmentLoan::find($id)->returned_at);

        $this->postJson("/api/equipment-loans/{$id}/return")
            ->assertStatus(422);
    }
}
