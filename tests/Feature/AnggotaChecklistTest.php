<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Tambah anggota massal dari checklist panel kegiatan (ketua tim / admin id 1). */
class AnggotaChecklistTest extends TestCase
{
    protected $admin; protected $ketua; protected $biasa;
    protected $timId; protected $projectId; protected $kegiatanId; protected $tahun;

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
        $buat('Fitria', '444');
        $buat('Rindy', '555');

        $this->timId = DB::table('master_tim_kerja')->insertGetId([
            'nama_tim_kerja' => 'Tim Diseminasi', 'nip_ketua_tim' => '222',
            'tahun_kerja' => $this->tahun, 'created_by' => 1]);
        $this->projectId = DB::table('master_project')->insertGetId([
            'tim_kerja_id' => $this->timId, 'nama_project' => 'Aplikasi TI', 'created_by' => 1]);
        $this->kegiatanId = DB::table('master_kegiatan_utama')->insertGetId([
            'tim_kerja_id' => $this->timId, 'project_id' => $this->projectId,
            'nama_kegiatan_utama' => 'Pengumpulan dan Pengolahan Wilkerstat', 'created_by' => 1]);
        // Fitria sudah anggota: harus dilewati saat ikut tercentang.
        DB::table('master_assign_anggota')->insert([
            'tim_kerja_id' => $this->timId, 'project_id' => $this->projectId,
            'kegiatan_utama_id' => $this->kegiatanId, 'anggota_nip' => '444', 'created_by' => 1]);
    }

    public function test_ketua_tambah_tiga_sekaligus_dobel_dilewati()
    {
        $this->actingAs($this->ketua)
            ->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota-bulk",
                ['anggota_nips' => ['333', '444', '555', '333']])
            ->assertRedirect(route('assigntim.index', ['tahun' => $this->tahun]))
            ->assertSessionHas('success', '2 anggota ditambahkan, 1 dilewati karena sudah anggota.');
        foreach (['333', '444', '555'] as $nip) {
            $this->assertSame(1, DB::table('master_assign_anggota')
                ->where('kegiatan_utama_id', $this->kegiatanId)->where('anggota_nip', $nip)->count());
        }
        $this->assertSame(3, DB::table('master_assign_anggota')->count());
    }

    public function test_bukan_ketua_403_dan_admin_bisa()
    {
        $this->actingAs($this->biasa)
            ->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota-bulk",
                ['anggota_nips' => ['333']])
            ->assertForbidden();
        $this->assertDatabaseMissing('master_assign_anggota', ['anggota_nip' => '333']);

        $this->actingAs($this->admin)
            ->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota-bulk",
                ['anggota_nips' => ['333', '555']])
            ->assertSessionHas('success', '2 anggota ditambahkan.');
        $this->assertSame(3, DB::table('master_assign_anggota')->count());
    }

    public function test_nip_tidak_valid_ditolak()
    {
        $this->actingAs($this->ketua)
            ->post("/assigntim/kelompok/kegiatan/{$this->kegiatanId}/anggota-bulk",
                ['anggota_nips' => ['999']])
            ->assertSessionHasErrors('anggota_nips.0');
        $this->assertSame(1, DB::table('master_assign_anggota')->count());
    }
}
