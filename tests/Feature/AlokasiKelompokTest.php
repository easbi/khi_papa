<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Alokasi berkelompok + hak ketua tim/admin id 1 (pengecualian lama dicabut). */
class AlokasiKelompokTest extends TestCase
{
    protected $admin; protected $ketua; protected $biasa; protected $pengecualian;
    protected $timId; protected $projectId; protected $kegiatanId; protected $anggotaId; protected $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite'); DB::reconnect('sqlite');
        $this->tahun = (int) date('Y');

        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('fullname')->nullable(); $t->string('username')->nullable();
            $t->string('email')->unique(); $t->timestamp('email_verified_at')->nullable();
            $t->string('password'); $t->string('nip')->nullable(); $t->string('organisasi')->nullable();
            $t->string('unit_kerja')->nullable(); $t->string('no_hp')->nullable();
            $t->string('profile_photo_path')->nullable(); $t->rememberToken()->nullable(); $t->timestamps();
        });
        Schema::create('app_settings', function (Blueprint $t) {
            $t->id(); $t->string('key', 100)->unique(); $t->string('value')->nullable(); $t->timestamps();
        });
        Schema::create('master_tim_kerja', function (Blueprint $t) {
            $t->id(); $t->string('nama_tim_kerja'); $t->string('nip_ketua_tim');
            $t->integer('tahun_kerja'); $t->unsignedBigInteger('created_by')->nullable(); $t->timestamps();
        });
        Schema::create('master_project', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('tim_kerja_id'); $t->string('nama_project');
            $t->unsignedBigInteger('created_by')->nullable(); $t->timestamps();
        });
        Schema::create('master_kegiatan_utama', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('tim_kerja_id')->nullable();
            $t->unsignedBigInteger('project_id'); $t->string('nama_kegiatan_utama');
            $t->unsignedBigInteger('created_by')->nullable(); $t->timestamps();
        });
        Schema::create('master_assign_anggota', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('tim_kerja_id'); $t->unsignedBigInteger('project_id');
            $t->unsignedBigInteger('kegiatan_utama_id'); $t->string('anggota_nip');
            $t->unsignedBigInteger('created_by')->nullable(); $t->timestamps();
        });

        $buat = fn ($nama, $nip) => User::create(['fullname' => $nama, 'username' => strtolower($nama),
            'email' => strtolower($nama) . '@example.test', 'password' => Hash::make('password'), 'nip' => $nip]);
        $this->admin = $buat('Admin', '111');       // id 1
        $this->ketua = $buat('Ketua', '222');
        $this->biasa = $buat('Biasa', '333');
        $buat('Anggota', '444');
        // Isi sampai id 17 (pengecualian lama) ada dan bukan ketua tim ini.
        for ($i = 5; $i <= 17; $i++) { $pengecualian = $buat('User' . $i, '9' . $i); }
        $this->pengecualian = $pengecualian;
        $this->assertSame(17, $this->pengecualian->id);

        $this->timId = DB::table('master_tim_kerja')->insertGetId([
            'nama_tim_kerja' => 'Tim Diseminasi', 'nip_ketua_tim' => '222',
            'tahun_kerja' => $this->tahun, 'created_by' => 1]);
        $this->projectId = DB::table('master_project')->insertGetId([
            'tim_kerja_id' => $this->timId, 'nama_project' => 'Aplikasi TI', 'created_by' => 1]);
        $this->kegiatanId = DB::table('master_kegiatan_utama')->insertGetId([
            'tim_kerja_id' => $this->timId, 'project_id' => $this->projectId,
            'nama_kegiatan_utama' => 'Pembaharuan Aplikasi Web', 'created_by' => 1]);
        $this->anggotaId = DB::table('master_assign_anggota')->insertGetId([
            'tim_kerja_id' => $this->timId, 'project_id' => $this->projectId,
            'kegiatan_utama_id' => $this->kegiatanId, 'anggota_nip' => '444', 'created_by' => 1]);
    }

    public function test_ketua_bisa_tambah_ubah_hapus_di_tempat()
    {
        $this->actingAs($this->ketua)->get('/assigntim?tahun=' . $this->tahun)
            ->assertOk()->assertSee('Tim Diseminasi')->assertSee('Anggota');
        $this->actingAs($this->ketua)
            ->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota", ['anggota_nip' => '333'])
            ->assertRedirect(route('assigntim.index', ['tahun' => $this->tahun]));
        $this->assertDatabaseHas('master_assign_anggota', ['anggota_nip' => '333']);
        // Anti-dobel
        $this->actingAs($this->ketua)
            ->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota", ['anggota_nip' => '333'])
            ->assertSessionHasErrors('anggota_nip');
        $this->assertSame(1, DB::table('master_assign_anggota')->where('anggota_nip', '333')->count());

        $this->actingAs($this->ketua)
            ->post("/assigntim/kelompok/tim/{$this->timId}/proyek", ['nama_project' => 'Proyek Baru'])
            ->assertSessionHasNoErrors();
        $proyekBaru = DB::table('master_project')->where('nama_project', 'Proyek Baru')->value('id');
        $this->actingAs($this->ketua)
            ->post("/assigntim/kelompok/proyek/{$proyekBaru}/kegiatan", ['nama_kegiatan_utama' => 'Kegiatan Baru'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('master_kegiatan_utama', ['nama_kegiatan_utama' => 'Kegiatan Baru', 'tim_kerja_id' => $this->timId]);

        $this->actingAs($this->ketua)->patch("/assigntim/kelompok/tim/{$this->timId}", ['nama_tim_kerja' => 'Tim Baru'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->ketua)->patch("/assigntim/kelompok/proyek/{$this->projectId}", ['nama_project' => 'Aplikasi TI 2'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->ketua)->patch("/assigntim/kelompok/kegiatan/{$this->kegiatanId}", ['nama_kegiatan_utama' => 'Kegiatan 2'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('master_tim_kerja', ['id' => $this->timId, 'nama_tim_kerja' => 'Tim Baru']);

        $this->actingAs($this->ketua)->delete("/assigntim/{$this->anggotaId}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('master_assign_anggota', ['id' => $this->anggotaId]);
    }

    public function test_biasa_dan_pengecualian_lama_403_semua_mutasi()
    {
        foreach ([$this->biasa, $this->pengecualian] as $user) {
            $this->actingAs($user)->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota", ['anggota_nip' => '333'])->assertForbidden();
            $this->actingAs($user)->post("/assigntim/kelompok/tim/{$this->timId}/proyek", ['nama_project' => 'X'])->assertForbidden();
            $this->actingAs($user)->post("/assigntim/kelompok/proyek/{$this->projectId}/kegiatan", ['nama_kegiatan_utama' => 'X'])->assertForbidden();
            $this->actingAs($user)->patch("/assigntim/kelompok/tim/{$this->timId}", ['nama_tim_kerja' => 'X'])->assertForbidden();
            $this->actingAs($user)->delete("/assigntim/kelompok/proyek/{$this->projectId}")->assertForbidden();
            $this->actingAs($user)->delete("/assigntim/{$this->anggotaId}")->assertForbidden();
            // Menu lama juga server-enforced
            $this->actingAs($user)->post('/project', ['tim_kerja_id' => $this->timId, 'nama_project' => 'X'])->assertForbidden();
            $this->actingAs($user)->put("/timkerja/{$this->timId}", [
                'nama_tim_kerja' => 'X', 'nip_ketua_tim' => '222', 'tahun_kerja' => $this->tahun])->assertForbidden();
            $this->actingAs($user)->delete("/kegiatanutama/{$this->kegiatanId}")->assertForbidden();
        }
        $this->assertSame(1, DB::table('master_project')->count());
        $this->assertSame(1, DB::table('master_assign_anggota')->count());
    }

    public function test_admin_bisa_semua_dan_hapus_proyek_berjenjang()
    {
        $this->actingAs($this->admin)
            ->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota", ['anggota_nip' => '333'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->delete("/assigntim/kelompok/proyek/{$this->projectId}")
            ->assertRedirect(route('assigntim.index', ['tahun' => $this->tahun]));
        $this->assertSame(0, DB::table('master_project')->count());
        $this->assertSame(0, DB::table('master_kegiatan_utama')->count());
        $this->assertSame(0, DB::table('master_assign_anggota')->count());
        $this->assertSame(1, DB::table('master_tim_kerja')->count());
    }
}
