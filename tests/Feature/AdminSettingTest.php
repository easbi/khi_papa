<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengaturan Admin (user id 1): pembukaan pendaftaran tim kerja
 * tahun berikutnya (selalu / hanya Desember / ditutup).
 */
class AdminSettingTest extends TestCase
{
    protected $admin;
    protected $employee;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fullname')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('nip')->nullable();
            $table->string('organisasi')->nullable();
            $table->string('unit_kerja')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->rememberToken()->nullable();
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('value')->nullable();
            $table->timestamps();
        });

        Schema::create('master_tim_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tim_kerja');
            $table->string('nip_ketua_tim');
            $table->integer('tahun_kerja');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $this->admin = User::create([
            'fullname' => 'Admin', 'username' => 'admin', 'email' => 'admin@example.test',
            'password' => Hash::make('password'), 'nip' => '111',
        ]);
        $this->employee = User::create([
            'fullname' => 'Pegawai', 'username' => 'pegawai', 'email' => 'pegawai@example.test',
            'password' => Hash::make('password'), 'nip' => '222',
        ]);
        $this->assertSame(1, $this->admin->id);
    }

    public function test_default_selalu_terbuka_dan_admin_bisa_buka_halaman()
    {
        $this->assertSame(AppSetting::MODE_SELALU, AppSetting::modePendaftaranTahunBerikutnya());
        $this->assertTrue(AppSetting::pendaftaranTahunBerikutnyaTerbuka());

        $this->actingAs($this->admin)->get('/pengaturan-admin')->assertOk();
    }

    public function test_non_admin_ditolak_403()
    {
        $this->actingAs($this->employee)->get('/pengaturan-admin')->assertForbidden();
        $this->actingAs($this->employee)
            ->put('/pengaturan-admin', ['pendaftaran_tahun_berikutnya' => 'tutup'])
            ->assertForbidden();
    }

    public function test_mode_tutup_menolak_tahun_berikutnya_tapi_tahun_berjalan_bisa()
    {
        $this->actingAs($this->admin)
            ->put('/pengaturan-admin', ['pendaftaran_tahun_berikutnya' => 'tutup'])
            ->assertRedirect(route('admin-settings.index'));
        $this->assertFalse(AppSetting::pendaftaranTahunBerikutnyaTerbuka());

        $tahun = (int) date('Y');
        $this->actingAs($this->employee)->post('/timkerja', [
            'nama_tim_kerja' => 'Tim Tahun Depan',
            'nip_ketua_tim' => '222',
            'tahun_kerja' => $tahun + 1,
        ])->assertSessionHasErrors('tahun_kerja');
        $this->assertDatabaseMissing('master_tim_kerja', ['tahun_kerja' => $tahun + 1]);

        $this->actingAs($this->employee)->post('/timkerja', [
            'nama_tim_kerja' => 'Tim Tahun Ini',
            'nip_ketua_tim' => '222',
            'tahun_kerja' => $tahun,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('master_tim_kerja', ['tahun_kerja' => $tahun]);
    }

    public function test_mode_desember_hanya_terbuka_di_desember()
    {
        AppSetting::setValue(AppSetting::KEY_PENDAFTARAN_TAHUN_BERIKUTNYA, AppSetting::MODE_DESEMBER);

        $this->assertSame((int) date('n') === 12, AppSetting::pendaftaranTahunBerikutnyaTerbuka());
    }
}
