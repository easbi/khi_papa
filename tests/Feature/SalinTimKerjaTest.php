<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Salin tim kerja per tim (opt-in) ke tahun berikutnya. */
class SalinTimKerjaTest extends TestCase
{
    protected $admin; protected $ketua; protected $timId; protected $projectId;
    protected $kegiatanId; protected $anggotaId; protected $tahun;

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

        $this->admin = User::create(['fullname' => 'Admin', 'username' => 'admin',
            'email' => 'admin@example.test', 'password' => Hash::make('password'), 'nip' => '111']);
        $this->ketua = User::create(['fullname' => 'Ketua', 'username' => 'ketua',
            'email' => 'ketua@example.test', 'password' => Hash::make('password'), 'nip' => '222']);
        User::create(['fullname' => 'Anggota', 'username' => 'anggota',
            'email' => 'anggota@example.test', 'password' => Hash::make('password'), 'nip' => '333']);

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
            'kegiatan_utama_id' => $this->kegiatanId, 'anggota_nip' => '333', 'created_by' => 1]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'nama_tim_kerja' => 'Tim Diseminasi',
            'project_ids' => [$this->projectId],
            'kegiatan_ids' => [$this->kegiatanId],
            'anggota_ids' => [$this->anggotaId],
        ], $override);
    }

    public function test_salin_lengkap_dan_sumber_tidak_berubah()
    {
        $this->actingAs($this->ketua)->get("/timkerja/{$this->timId}/salin")->assertOk();
        $this->actingAs($this->ketua)->post("/timkerja/{$this->timId}/salin", $this->payload())
            ->assertRedirect(route('timkerja.index', ['tahun' => $this->tahun + 1]));
        $this->assertDatabaseHas('master_tim_kerja', [
            'nama_tim_kerja' => 'Tim Diseminasi', 'tahun_kerja' => $this->tahun + 1,
            'nip_ketua_tim' => '222']);
        $this->assertSame(2, DB::table('master_project')->count());
        $this->assertSame(2, DB::table('master_kegiatan_utama')->count());
        $this->assertSame(2, DB::table('master_assign_anggota')->count());
        // Sumber utuh
        $this->assertDatabaseHas('master_tim_kerja', ['id' => $this->timId, 'tahun_kerja' => $this->tahun]);
    }

    public function test_lepas_centang_sebagian()
    {
        $this->actingAs($this->ketua)->post("/timkerja/{$this->timId}/salin",
            $this->payload(['anggota_ids' => []]))->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('master_kegiatan_utama')->count());
        $this->assertSame(1, DB::table('master_assign_anggota')->count());
    }

    public function test_anti_dobel_salin_dua_kali()
    {
        $this->actingAs($this->ketua)->post("/timkerja/{$this->timId}/salin", $this->payload());
        $this->actingAs($this->ketua)->post("/timkerja/{$this->timId}/salin", $this->payload())
            ->assertSessionHas('success');
        $this->assertSame(2, DB::table('master_tim_kerja')->count());
        $this->assertSame(2, DB::table('master_project')->count());
        $this->assertSame(2, DB::table('master_assign_anggota')->count());
    }

    public function test_ditutup_pengaturan_admin_menolak()
    {
        AppSetting::setValue(AppSetting::KEY_PENDAFTARAN_TAHUN_BERIKUTNYA, AppSetting::MODE_TUTUP);
        $this->actingAs($this->ketua)->post("/timkerja/{$this->timId}/salin", $this->payload())
            ->assertSessionHasErrors('salin');
        $this->assertSame(1, DB::table('master_tim_kerja')->count());
    }

    public function test_bukan_ketua_dan_bukan_admin_ditolak()
    {
        $lain = User::where('nip', '333')->first();
        $this->actingAs($lain)->get("/timkerja/{$this->timId}/salin")->assertForbidden();
        $this->actingAs($this->admin)->get("/timkerja/{$this->timId}/salin")->assertOk();
    }
}
