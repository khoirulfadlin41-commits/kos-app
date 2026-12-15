<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\KamarStandar;
use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenghuniApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::ADMIN]);
    }

    /** Kamar standar dengan status tersedia. */
    private function kamar(string $nomor = 'A1'): KamarStandar
    {
        return KamarStandar::create([
            'nomor_kamar' => $nomor,
            'luas' => 9,
            'harga_dasar' => 800000,
            'biaya_fasilitas' => 0,
        ]);
    }

    /** Data penghuni langsung (tanpa lewat API). */
    private function penghuni(KamarStandar $kamar, ?string $tglKeluar = null, ?User $user = null, string $nama = 'Budi'): Penghuni
    {
        return Penghuni::create([
            'nama' => $nama,
            'no_hp' => '081234567890',
            'tgl_masuk' => '2026-11-01',
            'tgl_keluar' => $tglKeluar,
            'kamar_id' => $kamar->id,
            'user_id' => $user?->id,
        ]);
    }

    public function test_daftar_penghuni_bisa_difilter_yang_aktif(): void
    {
        $this->penghuni($this->kamar('A1'));
        $this->penghuni($this->kamar('A2'), '2026-11-30');

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/penghuni?aktif=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Budi')
            ->assertJsonPath('data.0.aktif', true)
            ->assertJsonPath('data.0.kamar.nomor_kamar', 'A1');

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/penghuni?aktif=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.aktif', false);
    }

    public function test_detail_penghuni_menyertakan_info_kamar(): void
    {
        $penghuni = $this->penghuni($this->kamar('V9'));

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/penghuni/{$penghuni->id}")
            ->assertOk()
            ->assertJsonPath('data.nama', 'Budi')
            ->assertJsonPath('data.kamar.nomor_kamar', 'V9')
            ->assertJsonPath('data.kamar.tipe', 'standar')
            ->assertJsonPath('data.kamar.label_tipe', 'Standar')
            ->assertJsonPath('data.kamar.harga_sewa', 800000);
    }

    public function test_detail_penghuni_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/penghuni/999')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_penghuni_tidak_boleh_membuka_daftar_penghuni(): void
    {
        $user = User::factory()->create(['role' => Role::PENGHUNI]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/penghuni')
            ->assertForbidden();
    }

    public function test_penghuni_hanya_boleh_melihat_data_dirinya_sendiri(): void
    {
        $budi = User::factory()->create(['role' => Role::PENGHUNI]);
        $ani = User::factory()->create(['role' => Role::PENGHUNI]);

        $penghuniBudi = $this->penghuni($this->kamar('A1'), null, $budi, 'Budi');
        $penghuniAni = $this->penghuni($this->kamar('A2'), null, $ani, 'Ani');

        // Budi membuka data Ani -> ditolak policy.
        $this->actingAs($budi, 'sanctum')
            ->getJson("/api/penghuni/{$penghuniAni->id}")
            ->assertForbidden();

        // Budi membuka datanya sendiri -> boleh.
        $this->actingAs($budi, 'sanctum')
            ->getJson("/api/penghuni/{$penghuniBudi->id}")
            ->assertOk()
            ->assertJsonPath('data.nama', 'Budi');
    }

    public function test_check_in_berhasil_dan_kamar_menjadi_terisi(): void
    {
        $kamar = $this->kamar('A1');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/penghuni/check-in', [
                'nama' => 'Siti',
                'no_hp' => '081200001111',
                'tgl_masuk' => '2026-12-01',
                'kamar_id' => $kamar->id,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama', 'Siti')
            ->assertJsonPath('data.kamar.nomor_kamar', 'A1');

        $this->assertDatabaseHas('penghunis', ['nama' => 'Siti', 'kamar_id' => $kamar->id]);
        $this->assertSame('terisi', $kamar->fresh()->status->value);
    }

    public function test_check_in_kamar_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/penghuni/check-in', [
                'nama' => 'Siti',
                'no_hp' => '081200001111',
                'tgl_masuk' => '2026-12-01',
                'kamar_id' => 999,
            ])
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_check_in_kamar_tidak_tersedia_mengembalikan_409(): void
    {
        $kamar = $this->kamar('A1');
        $this->penghuni($kamar);
        $kamar->tandaiTerisi();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/penghuni/check-in', [
                'nama' => 'Siti',
                'no_hp' => '081200001111',
                'tgl_masuk' => '2026-12-01',
                'kamar_id' => $kamar->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('penghunis', 1);
    }

    public function test_check_in_tanpa_field_wajib_mengembalikan_422(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/penghuni/check-in', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama', 'no_hp', 'tgl_masuk', 'kamar_id']);
    }

    public function test_check_out_berhasil_dan_kamar_kembali_tersedia(): void
    {
        $kamar = $this->kamar('A1');
        $penghuni = $this->penghuni($kamar);
        $kamar->tandaiTerisi();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/penghuni/{$penghuni->id}/check-out", [
                'tanggal_keluar' => '2026-12-05',
            ])
            ->assertOk()
            ->assertJsonPath('data.tgl_keluar', '2026-12-05')
            ->assertJsonPath('data.aktif', false);

        $this->assertSame('tersedia', $kamar->fresh()->status->value);
    }

    public function test_check_out_dua_kali_mengembalikan_409(): void
    {
        $kamar = $this->kamar('A1');
        $penghuni = $this->penghuni($kamar);
        $kamar->tandaiTerisi();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/penghuni/{$penghuni->id}/check-out")
            ->assertOk();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/penghuni/{$penghuni->id}/check-out")
            ->assertStatus(409)
            ->assertJsonPath('success', false);
    }

    public function test_check_out_penghuni_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/penghuni/999/check-out')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_update_hanya_mengubah_nama_dan_no_hp(): void
    {
        $penghuni = $this->penghuni($this->kamar());

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/penghuni/{$penghuni->id}", [
                'nama' => 'Budi Santoso',
                'no_hp' => '089999999999',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Budi Santoso')
            ->assertJsonPath('data.no_hp', '089999999999');

        $this->assertDatabaseHas('penghunis', [
            'id' => $penghuni->id,
            'nama' => 'Budi Santoso',
            'no_hp' => '089999999999',
        ]);
    }

    public function test_update_kamar_dan_tanggal_ditolak_422(): void
    {
        $kamar = $this->kamar();
        $penghuni = $this->penghuni($kamar);
        $kamarLain = $this->kamar('A2');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/penghuni/{$penghuni->id}", [
                'kamar_id' => $kamarLain->id,
                'tgl_masuk' => '2026-01-01',
                'tgl_keluar' => '2026-01-02',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kamar_id', 'tgl_masuk', 'tgl_keluar']);

        $this->assertSame($kamar->id, $penghuni->fresh()->kamar_id);
    }

    public function test_ubah_data_penghuni_hanya_untuk_admin(): void
    {
        $userBiasa = User::factory()->create(['role' => Role::PENGHUNI]);
        $penghuni = $this->penghuni($this->kamar());

        $this->actingAs($userBiasa, 'sanctum')
            ->postJson('/api/penghuni/check-in', [
                'nama' => 'Siti',
                'no_hp' => '081200001111',
                'tgl_masuk' => '2026-12-01',
                'kamar_id' => $penghuni->kamar_id,
            ])
            ->assertForbidden();

        $this->actingAs($userBiasa, 'sanctum')
            ->putJson("/api/penghuni/{$penghuni->id}", ['nama' => 'X'])
            ->assertForbidden();
    }

    public function test_butuh_login(): void
    {
        $this->getJson('/api/penghuni')->assertUnauthorized();
    }
}
