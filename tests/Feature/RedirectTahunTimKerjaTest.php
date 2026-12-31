<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Redirect index Manajemen Tim Kerja tetap di tahun data sesudah store/update/destroy. */
class RedirectTahunTimKerjaTest extends TestCase
{
    protected $admin; protected $timId; protected $projectId;
    protected $kegiatanId; protected $anggotaId; protected $tahunDepan;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite'); DB::reconnect('sqlite');
        $this->tahunDepan = (int) date('Y') + 1;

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

        $this->admin = User::create(['fullname' => 'Admin', 'username' => 'admin',
            'email' => 'admin@example.test', 'password' => Hash::make('password'), 'nip' => '111']);

        $this->timId = DB::table('master_tim_kerja')->insertGetId([
            'nama_tim_kerja' => 'Tim Diseminasi', 'nip_ketua_tim' => '111',
            'tahun_kerja' => $this->tahunDepan, 'created_by' => 1]);
        $this->projectId = DB::table('master_project')->insertGetId([
            'tim_kerja_id' => $this->timId, 'nama_project' => 'Aplikasi TI', 'created_by' => 1]);
        $this->kegiatanId = DB::table('master_kegiatan_utama')->insertGetId([
            'tim_kerja_id' => $this->timId, 'project_id' => $this->projectId,
            'nama_kegiatan_utama' => 'Pembaharuan Aplikasi Web', 'created_by' => 1]);
        $this->anggotaId = DB::table('master_assign_anggota')->insertGetId([
            'tim_kerja_id' => $this->timId, 'project_id' => $this->projectId,
            'kegiatan_utama_id' => $this->kegiatanId, 'anggota_nip' => '333', 'created_by' => 1]);
    }

    public function test_update_kegiatan_utama_tahun_depan_redirect_tetap_tahun_depan()
    {
        $this->actingAs($this->admin)
            ->put("/kegiatanutama/{$this->kegiatanId}", ['nama_kegiatan_utama' => 'Nama Baru'])
            ->assertRedirect(route('kegiatanutama.index', ['tahun' => $this->tahunDepan]));
    }

    public function test_update_tim_proyek_alokasi_redirect_tahun_data()
    {
        $this->actingAs($this->admin)
            ->put("/timkerja/{$this->timId}", [
                'nama_tim_kerja' => 'Tim Diseminasi', 'nip_ketua_tim' => '111',
                'tahun_kerja' => $this->tahunDepan])
            ->assertRedirect(route('timkerja.index', ['tahun' => $this->tahunDepan]));

        $this->actingAs($this->admin)
            ->put("/project/{$this->projectId}", [
                'tim_kerja_id' => $this->timId, 'nama_project' => 'Aplikasi TI Baru'])
            ->assertRedirect(route('project.index', ['tahun' => $this->tahunDepan]));

        $this->actingAs($this->admin)
            ->put("/assigntim/{$this->anggotaId}", [
                'anggota_nip' => '444', 'kegiatan_utama_id' => $this->kegiatanId])
            ->assertRedirect(route('assigntim.index', ['tahun' => $this->tahunDepan]));
    }

    public function test_destroy_kegiatan_utama_redirect_tahun_sebelum_hapus()
    {
        $this->actingAs($this->admin)
            ->delete("/kegiatanutama/{$this->kegiatanId}")
            ->assertRedirect(route('kegiatanutama.index', ['tahun' => $this->tahunDepan]));
        $this->assertDatabaseMissing('master_kegiatan_utama', ['id' => $this->kegiatanId]);
    }
}
