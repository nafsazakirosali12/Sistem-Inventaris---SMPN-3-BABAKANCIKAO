<?php

namespace Tests\Feature;

use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSchoolProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'test_admin_profile'],
            [
                'name' => 'Admin Profile Test',
                'nip_nuptk' => '123456789012345680',
                'email' => 'admin_profile@smpn3babakancikao.sch.id',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );
    }

    public function test_guest_cannot_access_school_profile(): void
    {
        $response = $this->get(route('admin.profil.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_view_school_profile(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.profil.index'));

        $response->assertStatus(200);
        $response->assertSee('Profil Sekolah');
        $response->assertSee('Mode Baca (Read-Only)');
    }

    public function test_admin_can_update_school_profile(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.profil.update'), [
            'nama_sekolah' => 'SMPN 3 BABAKANCIKAO UPDATED',
            'npsn' => '87654321',
            'alamat' => 'Jl. Industri Ubrug No. 123, Purwakarta',
            'telepon' => '02641234567',
            'email' => 'info_new@smpn3babakancikao.sch.id',
            'instagram' => '@smpn3_official',
            'youtube' => '@smpn3_channel',
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Kabupaten Purwakarta',
            'bidang' => 'Pendidikan',
            'unit_organisasi' => 'Dinas Pendidikan',
            'sub_unit_organisasi' => 'SMPN 3 Babakancikao',
            'upb' => 'SMPN 3 Babakancikao',
            'no_kode_lokasi' => '12.34.56.78.90',
            'nama_kepala_sekolah' => 'Drs. H. Ahmad Dahlan, M.Pd',
            'nip_kepala_sekolah' => '19750101 200003 1 001',
            'nama_pembuat' => 'Budi Santoso, S.Kom',
            'nip_pembuat' => '19820512 201001 2 005',
        ]);

        $response->assertRedirect(route('admin.profil.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('school_profiles', [
            'nama_sekolah' => 'SMPN 3 BABAKANCIKAO UPDATED',
            'npsn' => '87654321',
            'instagram' => '@smpn3_official',
            'nama_kepala_sekolah' => 'Drs. H. Ahmad Dahlan, M.Pd',
            'nip_kepala_sekolah' => '19750101 200003 1 001',
            'nama_pembuat' => 'Budi Santoso, S.Kom',
            'nip_pembuat' => '19820512 201001 2 005',
        ]);
    }

    public function test_npsn_must_be_8_digits(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.profil.update'), [
            'nama_sekolah' => 'SMPN 3 BABAKANCIKAO',
            'npsn' => '12345', // Only 5 digits
            'alamat' => 'Jl. Industri Ubrug',
        ]);

        $response->assertSessionHasErrors('npsn');
    }

    public function test_admin_can_update_sarpras_schedule_and_it_syncs_to_peminjam(): void
    {
        $peminjam = User::create([
            'name' => 'Guru Peminjam Test',
            'username' => 'guru_schedule_test',
            'password' => bcrypt('password'),
            'role' => 'peminjam',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.profil.update'), [
            'nama_sekolah' => 'SMPN 3 BABAKANCIKAO',
            'npsn' => '20203040',
            'alamat' => 'Jl. Industri Ubrug',
            'hari_layanan' => 'Senin s.d. Sabtu',
            'jam_buka' => '08:00',
            'jam_tutup' => '16:00',
            'hari_operasional' => [1, 2, 3, 4, 5, 6],
        ]);

        $response->assertRedirect(route('admin.profil.index'));
        $response->assertSessionHas('success');

        $profile = SchoolProfile::first();
        $this->assertNotNull($profile);
        $this->assertEquals('Senin s.d. Sabtu', $profile->hari_layanan);
        $this->assertEquals('08:00', $profile->jam_buka);
        $this->assertEquals('16:00', $profile->jam_tutup);
        $this->assertEquals([1, 2, 3, 4, 5, 6], $profile->hari_operasional);

        // Beranda peminjam harus menampilkan jadwal yang diperbarui
        $homeResponse = $this->actingAs($peminjam)->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Senin s.d. Sabtu, Pukul 08.00 – 16.00 WIB');

        // Halaman form peminjaman harus menyertakan konfigurasi jam baru
        $catalogResponse = $this->actingAs($peminjam)->get(route('peminjam.inventaris.index'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertSee('jamBuka: "08:00"');
        $catalogResponse->assertSee('jamTutup: "16:00"');
        $catalogResponse->assertSee('hariLayanan: "Senin s.d. Sabtu"');
    }

    public function test_jam_tutup_must_be_after_jam_buka(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.profil.update'), [
            'nama_sekolah' => 'SMPN 3 BABAKANCIKAO',
            'npsn' => '20203040',
            'alamat' => 'Jl. Industri Ubrug',
            'hari_layanan' => 'Senin s.d. Jumat',
            'jam_buka' => '14:00',
            'jam_tutup' => '08:00',
            'hari_operasional' => [1, 2, 3, 4, 5],
        ]);

        $response->assertSessionHasErrors('jam_tutup');
    }
}
